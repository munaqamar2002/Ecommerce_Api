<?php

namespace HMsoft\Cms\Http\Middleware;

use Closure;
use HMsoft\Cms\Facades\CmsResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CmsOptionalAuth
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ...$guards): Response
    {

        if (empty($guards)) {
            $guards = array_keys(config('auth.guards'));
        }
        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                Auth::shouldUse($guard);
                $request->setUserResolver(function () use ($guard) {
                    return Auth::guard($guard)->user();
                });

                break;
            }
        }
        return $next($request);
    }

    // public function handle(Request $request, Closure $next, ...$guards): Response
    // {
    //     if (empty($guards)) {
    //         $guards = array_keys(config('auth.guards'));
    //     }

    //     foreach ($guards as $guard) {

    //         $authGuard = Auth::guard($guard);

    //         // 🔍 هل يوجد أي credentials مرسلة؟
    //         $hasCredentials =
    //             $request->bearerToken() ||                    // API Bearer token
    //             $request->header('Authorization') ||          // أي Authorization header
    //             ($request->hasCookie(config('session.cookie')) && !$request->is('api/*')); // session (web only)

    //         // 🧠 حاول تجيب المستخدم
    //         $user = $authGuard->user();

    //         // ❌ في credentials لكن المستخدم غير صالح (expired / invalid)
    //         if ($hasCredentials && !$user) {

    //             /** @var Response  */
    //             $res = CmsResponse::error(
    //                 message: 'Unauthenticated (invalid or expired credentials)',
    //                 state: 401
    //             );
    //             return $res;
    //             // return response()->json([
    //             //     'message' => 'Unauthenticated (invalid or expired credentials)'
    //             // ], 401);
    //         }

    //         // ✅ المستخدم authenticated
    //         if ($user) {
    //             Auth::shouldUse($guard);

    //             $request->setUserResolver(function () use ($guard) {
    //                 return Auth::guard($guard)->user();
    //             });

    //             break;
    //         }
    //     }

    //     return $next($request);
    // }
}
