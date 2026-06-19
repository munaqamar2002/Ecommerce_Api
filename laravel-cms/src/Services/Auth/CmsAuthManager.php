<?php

namespace HMsoft\Cms\Services\Auth;

use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Http\Middleware\CustomEnsureFrontendRequestsAreStateful;
use HMsoft\Cms\Services\Auth\CmsTwoFactorService;
use HMsoft\Cms\Services\Auth\CmsPasswordResetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

/**
 * مدير عمليات المصادقة الموحد.
 * تم تصميمه ليكون محايداً تجاه نوع التوكن أو طريقة الحفظ (Stateless/Stateful).
 */
class CmsAuthManager
{
    public function __construct(
        protected CmsTwoFactorService $twoFactorService,
        protected CmsPasswordResetService $passwordResetService
    ) {}

    /**
     * هل يجب إخضاع هذا المستخدم لتحدي المصادقة الثنائية؟
     * * @param mixed $user
     * @return bool
     */
    public function mustChallenge($user): bool
    {
        return method_exists($user, 'isCmsTwoFactorEnabled')
            ? $user->isCmsTwoFactorEnabled()
            : false;
    }

    /**
     * تنفيذ "التحدي" (إرسال إيميل أو تجهيز بيانات TOTP).
     * المطور يستدعي هذه الميثود إذا أعادت mustChallenge قيمة true.
     */
    public function challenge($user): array
    {
        return $this->twoFactorService->handleLoginAttempt($user);
    }

    /**
     * التحقق النهائي من الكود المدخل (سواء كان إيميل أو تطبيق).
     */
    public function verify($user, string $code): bool
    {
        return $this->twoFactorService->verifyCode($user, $code);
    }


    public function sendResetLink($authModelClass, string $identifier): void
    {
        $this->passwordResetService->sendResetCode($authModelClass, $identifier);
    }


    public function verifyResetCode($authModelClass, string $identifier, $code): bool
    {
        return $this->passwordResetService->validateCode($authModelClass, $identifier, $code);
    }

    /**
     * خدمات إعادة تعيين كلمة المرور - التحقق والتغيير.
     */
    public function resetPassword($authModelClass, string $identifier, string $code, string $password): bool
    {
        return $this->passwordResetService->resetPassword($authModelClass, $identifier, $code, $password);
    }

    /**
     * الوصول المباشر لخدمة TOTP لإعدادات الحساب (QR Code).
     */
    public function twoFactor(): CmsTwoFactorService
    {
        return $this->twoFactorService;
    }

    /**
     * معالج محاولة الدخول الذكي.
     * @param mixed $user
     * @return \Illuminate\Http\JsonResponse|null
     */
    public function handleLoginAttempt($user)
    {
        // 1. التحقق هل المستخدم مفعل للخاصية باستخدام ميثود mustChallenge الموجودة في المانجر
        if (!$this->mustChallenge($user)) {
            return null;
        }

        // 2. طلب بيانات التحدي من خدمة الـ 2FA
        $challengeData = $this->twoFactorService->handleLoginAttempt($user);

        // 3. إرجاع الرد بتنسيق PMA المتوافق مع Postman
        // نستخدم ميثود sendResponse من تريت CmsResponseHelper لتوحيد الخرج
        return  [
            'requires_2fa' => true,
            'type'         => $challengeData['type'] ?? 'totp', // التأكد من عدم وجود null
            'user_id'      => $user->getKey(),
            'message'      => $challengeData['message'],
        ];
    }

    /**
     * تفعيل نظام الحماية المرن (Cookies + Tokens)
     */
    public function useFlexibleAuth(): self
    {
        // استبدال ميدل وير سانكتوم بنسختك المطورة تلقائياً
        app()->bind(
            EnsureFrontendRequestsAreStateful::class,
            CustomEnsureFrontendRequestsAreStateful::class
        );

        // ضبط الإعدادات الأساسية لضمان عمل الكوكيز
        Config::set('cors.supports_credentials', true);
        Config::set('session.http_only', true);

        return $this;
    }

    /**
     * تحديد النطاقات التي تدعم الكوكيز (Stateful Domains)
     */
    public function statefulDomains(array $domains): self
    {
        Config::set('sanctum.stateful', $domains);
        return $this;
    }

    /**
     * تحديد التطبيقات التي تعمل بنظام التوكين فقط (Stateless)
     * سيتم فحصها عبر الهيدر X-Client-Application في الملف الذي تملكه
     */
    public function statelessClients(array $clients): self
    {
        Config::set('cms.auth.stateless_clients', $clients);
        return $this;
    }

    public function registerOptionalAuth(string $alias = "cms-optional"): self
    {
        // تسجيل الميدل وير في لارافيل باسم سهل
        app('router')->aliasMiddleware($alias, \HMsoft\Cms\Http\Middleware\CmsOptionalAuth::class);

        return $this;
    }
}
