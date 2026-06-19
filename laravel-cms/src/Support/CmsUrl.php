<?php

namespace HMsoft\Cms\Support;

use Illuminate\Http\Request;

class CmsUrl
{
    public static function wasProtectedRoute($url)
    {
        try {
            $path = parse_url($url, PHP_URL_PATH);
            $route = app('router')->getRoutes()->match(Request::create($path));
            $middlewares = $route->gatherMiddleware();

            return collect($middlewares)->contains(fn($m) => $m === 'auth' || $m === 'auth:sanctum');
        } catch (\Exception $e) {
            return false;
        }
    }
}
