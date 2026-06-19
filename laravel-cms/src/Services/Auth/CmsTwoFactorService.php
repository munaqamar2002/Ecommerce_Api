<?php

namespace HMsoft\Cms\Services\Auth;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use HMsoft\Cms\Mail\TwoFactorCodeMail;
use Carbon\Carbon;

class CmsTwoFactorService
{
    public function __construct(protected CmsTotpService $totpService) {}

    /**
     * تجهيز إعدادات TOTP وتوليد السر و رابط الـ QR Code.
     * يستخدم المسارات الديناميكية من الموديل.
     */
    public function prepareTotpSetup($user): array
    {
        $secret = $this->totpService->generateSecret();
        $appName = config('app.name', 'Laravel CMS');

        // جلب رابط QR (يمكنك تغيير المزود من هنا مستقبلاً)
        $qrUrl = $this->totpService->getQrUrl($appName, $user->email, $secret);
        $qrImage = 'https://quickchart.io/qr?text=' . urlencode($qrUrl);

        return [
            'secret' => $secret,
            'qr_code_url' => $qrUrl,
            'qr_image' => $qrImage
        ];
    }

    /**
     * التحقق من الكود المدخل وتفعيل الـ 2FA.
     */
    public function confirmTotp($user, string $secret, string $code): bool
    {
        if ($this->totpService->verify($secret, $code)) {
            $user->update([
                $user->getCmsAuthColumn('two_fa_enabled') => true,
                $user->getCmsAuthColumn('two_fa_type')    => 'totp',
                $user->getCmsAuthColumn('two_fa_secret')  => $secret
            ]);
            return true;
        }
        return false;
    }

    public function disableTwoFactor($user): bool
    {
        $user->update([
            $user->getCmsAuthColumn('two_fa_enabled') => false,
            $user->getCmsAuthColumn('two_fa_type') => null,
            $user->getCmsAuthColumn('two_fa_secret') => null,
            $user->getCmsAuthColumn('two_fa_email_code') => null,
            $user->getCmsAuthColumn('two_fa_email_expires_at') => null
        ]);

        return true;
    }


    /**
     * معالجة محاولة الدخول وإرسال التحدي المناسب (Email OTP أو TOTP).
     * * @param mixed $user
     * @return array
     */
    public function handleLoginAttempt($user): array
    {
        // 1. جلب اسم عمود "نوع المصادقة" من خريطة الأعمدة في الموديل
        $typeColumn = $user->getCmsAuthColumn('two_fa_type');

        // 2. جلب القيمة (email أو totp). نضع 'totp' كقيمة افتراضية إذا كانت null لمنع الخطأ الذي ظهر عندك
        $type = $user->{$typeColumn} ?? 'totp';

        // 3. إذا كان الخيار هو البريد الإلكتروني، نقوم بتوليد وإرسال الكود فوراً
        if ($type === 'email') {
            $this->sendEmailOtp($user);
        }

        // 4. إرجاع مصفوفة البيانات التي سيستهلكها الـ Manager لبناء رد الـ JSON النهائي
        return [
            'type'    => $type,
            'message' => $type === 'email'
                ? __('cms::auth.2fa.email_otp_sent')
                : __('cms::auth.2fa.totp_required')
        ];
    }

    /**
     * التحقق من صحة الكود (Email أو TOTP) بشكل محايد.
     */
    public function verifyCode($user, string $code): bool
    {
        $type = $user->{$user->getCmsAuthColumn('two_fa_type')};

        if ($type === 'totp') {
            $secret = $user->{$user->getCmsAuthColumn('two_fa_secret')};
            return $this->totpService->verify($secret, $code);
        }

        if ($type === 'email') {
            $storedCode = $user->{$user->getCmsAuthColumn('two_fa_email_code')};
            $expiresAt  = $user->{$user->getCmsAuthColumn('two_fa_email_expires_at')};

            if (!$storedCode || Carbon::now()->gt($expiresAt)) {
                return false;
            }

            if (Hash::check($code, $storedCode)) {
                // تنظيف الكود بعد الاستخدام لزيادة الأمان
                $user->update([
                    $user->getCmsAuthColumn('two_fa_email_code') => null,
                    $user->getCmsAuthColumn('two_fa_email_expires_at') => null
                ]);
                return true;
            }
        }

        return false;
    }

    /**
     * توليد وإرسال كود OTP عبر الإيميل.
     */
    public function sendEmailOtp($user, ?string $code = null): void
    {
        $code = $code ?? (string) random_int(100000, 999999);

        $user->update([
            $user->getCmsAuthColumn('two_fa_email_code') => Hash::make($code),
            $user->getCmsAuthColumn('two_fa_email_expires_at') => Carbon::now()->addMinutes(10)
        ]);

        Mail::to($user->email)->send(new TwoFactorCodeMail($code));
    }

    public function confirmEmail($user, string $code): bool
    {
        $storedCode = $user->{$user->getCmsAuthColumn('two_fa_email_code')};
        $expiresAt  = $user->{$user->getCmsAuthColumn('two_fa_email_expires_at')};

        if (!$storedCode || Carbon::now()->gt($expiresAt)) {
            return false;
        }
        $isValid = Hash::check($code, $storedCode);
        if (!$isValid) {
            return false;
        }
        $user->update([
            $user->getCmsAuthColumn('two_fa_type') => 'email',
            $user->getCmsAuthColumn('two_fa_enabled') => true,
            $user->getCmsAuthColumn('two_fa_secret') => null,
            $user->getCmsAuthColumn('two_fa_email_code') => null,
            $user->getCmsAuthColumn('two_fa_email_expires_at') => null
        ]);
        return true;
    }

    /**
     * دالة التحقق (نضيفها هنا لضمان عمل الشرط في الـ Manager بشكل صحيح)
     */
    public function mustChallenge($user): bool
    {
        return method_exists($user, 'isCmsTwoFactorEnabled') && $user->isCmsTwoFactorEnabled();
    }
}
