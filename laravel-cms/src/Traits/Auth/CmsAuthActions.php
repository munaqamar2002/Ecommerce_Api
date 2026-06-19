<?php

namespace HMsoft\Cms\Traits\Auth;

use Illuminate\Http\Request;
use HMsoft\Cms\Facades\CmsAuth;
use Illuminate\Support\Facades\Auth;

trait CmsAuthActions
{
    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required']);

        if (!Auth::validate($credentials)) {
            return response()->json(['message' => __('cms::auth.failed')], 422);
        }

        $user = config('auth.providers.users.model')::where('email', $request->email)->first();

        $statusCol = $user->getCmsAuthColumn('two_fa_enabled');
        if ($user->{$statusCol}) {
            $result = CmsAuth::handleLoginAttempt($user);
            return response()->json(['requires_2fa' => true, 'user_id' => $user->id, 'message' => $result['message']]);
        }

        return $this->authenticated($user);
    }

    protected function authenticated($user)
    {
        return response()->json([
            'user' => $user,
            'token' => $user->createToken('token')->plainTextToken
        ]);
    }
}
