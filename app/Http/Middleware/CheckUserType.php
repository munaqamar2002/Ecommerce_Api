<?php

namespace App\Http\Middleware;

use Closure;
use HMsoft\Cms\Facades\CmsResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserType
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  mixed  ...$types
     */
    public function handle(Request $request, Closure $next, ...$types): Response
    {
        // 1. التحقق أولاً من أن المستخدم مسجل دخوله
        if (!Auth::check()) {

            /** @var \Symfony\Component\HttpFoundation\Response $res */

            $res = CmsResponse::error(message: 'Unauthenticated.', state: 401);
            return  $res;

            // return response()->json(['message' => 'Unauthenticated.'], 401);
            // أو يمكنك عمل Redirect لصفحة تسجيل الدخول إذا لم يكن API
            // return redirect()->route('login');
        }

        // 2. التحقق مما إذا كان نوع المستخدم الحالي موجود ضمن الأنواع الممررة
        if (!in_array(Auth::user()->type, $types)) {
            return response()->json(['message' => 'Forbidden: You do not have the required permissions.'], 403);
            // return abort(403, 'Unauthorized action.');
        }

        // 3. إذا كان النوع صحيحاً، دعه يكمل الطلب
        return $next($request);
    }
}
