<?php

namespace HMsoft\Cms\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool mustChallenge($user)
 * @method static array challenge($user)
 * @method static bool verify($user, string $code)
 * @method static void sendResetLink(string $email)
 * @method static bool resetPassword(string $email, string $code, string $password)
 * @method static \HMsoft\Cms\Services\Auth\CmsTwoFactorService twoFactor()
 * @method static \Illuminate\Http\JsonResponse|null handleLoginAttempt($user)
 * @method static \HMsoft\Cms\Services\Auth\CmsAuthManager useFlexibleAuth()
 * @method static \HMsoft\Cms\Services\Auth\CmsAuthManager statefulDomains(array $domains)
 * @method static \HMsoft\Cms\Services\Auth\CmsAuthManager statelessClients(array $clients)
 * * @see \HMsoft\Cms\Services\Auth\CmsAuthManager
 */
class CmsAuth extends Facade
{
    /**
     * الحصول على الاسم المسجل للمكون في الحاوية (Container).
     */
    protected static function getFacadeAccessor(): string
    {
        // هذا الاسم 'cms-auth' هو ما سنستخدمه لربط الكلاس في الـ ServiceProvider
        return 'cms-auth';
    }
}
