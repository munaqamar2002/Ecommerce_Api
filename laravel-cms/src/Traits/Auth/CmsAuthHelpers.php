<?php

namespace HMsoft\Cms\Traits\Auth;

use Illuminate\Http\Request;
use HMsoft\Cms\Facades\CmsAuth;
use HMsoft\Cms\Facades\CmsResponse;

trait CmsAuthHelpers
{
    /**
     * المحلل الخاص بالمستخدم.
     * المطور يمكنه إعادة تعريف هذه الدالة في الـ Controller الخاص به.
     */
    protected function resolveCmsUser(Request $request)
    {
        return auth()->user();
    }

    public function enableTotp(Request $request)
    {
        // نستخدم المحلل بدلاً من auth() مباشرة
        $user = $this->resolveCmsUser($request);

        if (!$user) {
            return CmsResponse::error(message: __('cms::auth.unauthorized'), state: 401);
        }

        $data = CmsAuth::twoFactor()->prepareTotpSetup($user);
        return CmsResponse::success(message: __('cms::auth.scan_qr_code'), data: $data);
    }

    public function confirmTotp(Request $request)
    {
        $request->validate(['secret' => 'required', 'code' => 'required']);

        $user = $this->resolveCmsUser($request);

        if (!$user) {
            return CmsResponse::error(message: __('cms::auth.unauthorized'), state: 401);
        }

        $success = CmsAuth::twoFactor()->confirmTotp($user, $request->secret, $request->code);

        if ($success) {
            return CmsResponse::success(message: __('cms::auth.totp_enabled_successfully'), data: []);
        }

        return CmsResponse::error(message: __('cms::auth.invalid_code'), state: 422);
    }
}
