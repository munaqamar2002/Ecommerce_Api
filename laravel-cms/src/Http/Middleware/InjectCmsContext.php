<?php

namespace HMsoft\Cms\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InjectCmsContext
{
    /**
     * هذا الميدل وير يقوم بسحب البيانات المخزنة في إعدادات المسار (Route Defaults)
     * ودمجها داخل الـ Request كأنها مرسلة من المستخدم.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. الوصول للمسار الحالي وجلب البيانات المحقونة
        $route = $request->route();

        // نتحقق من وجود المسار والبيانات المحقونة _cms_injected_data
        if ($route && isset($route->defaults['_cms_injected_data'])) {
            $injectedData = $route->defaults['_cms_injected_data'];

            // 2. دمج البيانات ديناميكياً في الـ Request
            // الـ merge تجعل البيانات متوفرة عبر $request->all() و $request->input()
            if (is_array($injectedData) && !empty($injectedData)) {
                $request->merge($injectedData);
            }
        }

        return $next($request);
    }
}
