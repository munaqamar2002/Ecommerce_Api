<?php

namespace HMsoft\Cms\Services\Auth;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use HMsoft\Cms\Mail\ResetCodeMail;
use Carbon\Carbon;
use Exception;

/**
 * خدمة إدارة إعادة تعيين كلمة المرور المستقلة.
 * تدعم تمرير الموديل كمعامل (Param) لضمان عدم الارتباط بموديل محدد.
 */
class CmsPasswordResetService
{
    protected int $otpLength;
    protected int $otpExpiryMinutes;
    protected int $maxOtpRequests;
    protected int $maxWrongOtpAttempts;

    public function __construct()
    {
        // جلب الإعدادات من ملف config مع قيم افتراضية آمنة
        $this->otpLength = config('cms.auth.password_reset.otp_length', 6);
        $this->otpExpiryMinutes = config('cms.auth.password_reset.otp_expiry_minutes', 15);
        $this->maxOtpRequests = config('cms.auth.password_reset.max_otp_requests', 3);
        $this->maxWrongOtpAttempts = config('cms.auth.password_reset.max_wrong_otp_attempts', 5);
    }

    /**
     * 1. إرسال كود التحقق (OTP) لموديل معين.
     * @param string $authModelClass كلاس الموديل (مثل \App\Models\User)
     * @param string $identifier المعرف (إيميل أو موبايل)
     */
    public function sendResetCode(string $authModelClass, string $identifier): void
    {
        $userModel = new $authModelClass();
        $emailColumn = $userModel->getCmsAuthColumn('email');
        $mobileColumn = $userModel->getCmsAuthColumn('mobile');
        // البحث عن المستخدم ديناميكياً في الموديل الممرر
        $identifierColumn = $emailColumn;
        switch ($identifier) {
            case filter_var($identifier, FILTER_VALIDATE_EMAIL):
                $identifierColumn = $emailColumn;
                break;
            case filter_var($identifier, FILTER_VALIDATE_INT):
                $identifierColumn = $mobileColumn;
                break;
            default:
                throw new Exception(__('cms::auth.invalid_identifier'));
        }
        $user = $userModel::where($identifierColumn, $identifier)->first();

        if (!$user) {
            // لا نعطي خطأ صريحاً لأسباب أمنية (User Enumeration Protection)
            return;
        }

        $email = $user->{$emailColumn};
        $ip = request()->ip();

        $emailKey = $this->getCacheKey('limit_email', $email);
        $ipKey = $this->getCacheKey('limit_ip', $ip);

        // التحقق من قيود الطلب (Rate Limiting)
        if (Cache::get($emailKey, 0) >= $this->maxOtpRequests) {
            throw new Exception(__('cms::auth.too_many_requests'));
        }

        // توليد الكود وتخزينه مشفراً
        $otp = $this->generateOtp();

        DB::table('password_reset_tokens')->updateOrInsert(
            [$emailColumn => $email],
            ['token' => Hash::make($otp), 'created_at' => now()]
        );

        // إرسال الإيميل
        Mail::to($email)->send(new ResetCodeMail($otp));

        // تحديث عدادات الحماية
        Cache::put($emailKey, Cache::get($emailKey, 0) + 1, now()->addMinutes(15));
        Cache::put($ipKey, Cache::get($ipKey, 0) + 1, now()->addMinutes(15));

        $this->resetWrongAttempts($email);
    }

    /**
     * 2. التحقق من صحة الكود المدخل لموديل معين.
     * @param string $authModelClass كلاس الموديل (مثل \App\Models\User)
     * @param string $identifier المعرف (إيميل أو موبايل)
     * @param string $otp الكود المدخل
     * @return bool
     * @throws Exception
     */
    public function validateCode(string $authModelClass, string $identifier, string $otp): bool
    {
        $userModel = new $authModelClass();
        $emailColumn = $userModel->getCmsAuthColumn('email');
        $mobileColumn = $userModel->getCmsAuthColumn('mobile');

        $identifierColumn = $emailColumn;
        switch ($identifier) {
            case filter_var($identifier, FILTER_VALIDATE_EMAIL):
                $identifierColumn = $emailColumn;
                break;
            case filter_var($identifier, FILTER_VALIDATE_INT):
                $identifierColumn = $mobileColumn;
                break;
        }
        $user = $userModel::where($identifierColumn, $identifier)->first();

        if (!$user) {
            throw new Exception(__('cms::auth.invalid_otp'));
        }

        $record = DB::table('password_reset_tokens')->where($emailColumn, $user->{$emailColumn})->first();

        if (!$record) {
            throw new Exception(__('cms::auth.invalid_otp'));
        }

        // التحقق من انتهاء الصلاحية
        if (Carbon::parse($record->created_at)->addMinutes($this->otpExpiryMinutes)->isPast()) {
            $this->deleteToken($user->{$emailColumn});
            throw new Exception(__('cms::auth.invalid_otp'));
        }

        // الحماية من التخمين
        if ($this->getWrongAttempts($user->{$emailColumn}) >= $this->maxWrongOtpAttempts) {
            throw new Exception(__('cms::auth.too_many_wrong_attempts'));
        }

        if (!Hash::check($otp, $record->token)) {
            $this->incrementWrongAttempts($user->{$emailColumn});
            throw new Exception(__('cms::auth.invalid_otp'));
        }

        return true;
    }

    /**
     * 3. تنفيذ إعادة تعيين كلمة المرور الفعلية.
     * @param string $authModelClass كلاس الموديل (مثل \App\Models\User)
     * @param string $identifier المعرف (إيميل أو موبايل)
     * @param string $otp الكود المدخل
     * @param string $newPassword الكلمة الجديدة
     * @return bool
     * @throws Exception
     */
    public function resetPassword(string $authModelClass, string $identifier, string $otp, string $newPassword): bool
    {
        $userModel = new $authModelClass();
        // التحقق من الكود أولاً
        if (!$this->validateCode($authModelClass, $identifier, $otp)) {
            return false;
        }

        $emailColumn = $userModel->getCmsAuthColumn('email');
        $mobileColumn = $userModel->getCmsAuthColumn('mobile');

        $identifierColumn = $emailColumn;
        switch ($identifier) {
            case filter_var($identifier, FILTER_VALIDATE_EMAIL):
                $identifierColumn = $emailColumn;
                break;
            case filter_var($identifier, FILTER_VALIDATE_INT):
                $identifierColumn = $mobileColumn;
                break;
        }
        $user = $userModel::where($identifierColumn, $identifier)->first();

        if (!$user) return false;

        // تحديث كلمة المرور
        $user->password = Hash::make($newPassword);
        $user->save();

        // تنظيف البيانات المؤقتة
        $this->deleteToken($user->{$emailColumn});
        $this->resetWrongAttempts($user->{$emailColumn});
        Cache::forget($this->getCacheKey('limit_email', $user->{$emailColumn}));

        return true;
    }

    protected function generateOtp(): string
    {
        $min = (int) str_pad('1', $this->otpLength, '0', STR_PAD_RIGHT);
        $max = (int) str_pad('', $this->otpLength, '9', STR_PAD_RIGHT);
        return (string) random_int($min, $max);
    }

    protected function deleteToken(string $email): void
    {

        DB::table('password_reset_tokens')->where('email', $email)->delete();
    }

    protected function getWrongAttempts(string $email): int
    {

        return Cache::get($this->getCacheKey('wrong_attempts', $email), 0);
    }

    protected function incrementWrongAttempts(string $email): void
    {
        $key = $this->getCacheKey('wrong_attempts', $email);
        Cache::put($key, Cache::get($key, 0) + 1, now()->addHour());
    }

    protected function resetWrongAttempts(string $email): void
    {
        Cache::forget($this->getCacheKey('wrong_attempts', $email));
    }

    protected function getCacheKey(string $type, string $id): string
    {
        return "cms_auth_pwd_reset_{$type}_" . sha1($id);
    }
}
