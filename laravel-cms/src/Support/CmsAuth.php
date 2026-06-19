<?php

namespace HMsoft\Cms\Support;

class CmsAuth
{
    public static function getAuthUser($request = null)
    {
        if (is_null($request)) {
            $request = request();
        }

        $user = null;
        if (auth('web')->check()) {
            $user = auth('web')->user();
        }

        return $user ?? 'offline';
    }
}
