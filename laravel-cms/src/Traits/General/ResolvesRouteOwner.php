<?php

namespace HMsoft\Cms\Traits\General;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

trait ResolvesRouteOwner
{

    public function resolveOwner(Request $request): Model
    {
        $route = $request->route();

        $parameters = $route->parameters();

        $owner = collect($parameters)->first(fn($value) => $value instanceof Model);

        if ($owner) {
            return $owner;
        }

        $value = collect($parameters)->first();

        if (is_string($value)) {
            return \HMsoft\Cms\Models\Legal\Legal::where('type', $value)
                ->orWhere('id', $value)
                ->firstOrFail();
        }

        abort(404, "Owner model could not be resolved from the route.");
    }

    /**
     * استخراج بارامتر محدد من الرابط (مثل 'feature' أو 'id').
     * هذا يحل مشكلة الخطأ "Method resolveRouteParameter not found".
     * * @param Request $request
     * @param string $key اسم البارامتر في الرابط
     * @return mixed
     */
    public function resolveRouteParameter(Request $request, string $key)
    {
        // جلب القيمة سواء كانت كائناً محقوناً (Injected) أو نصاً (ID)
        return $request->route($key) ?? $request->route()->parameter($key);
    }

    /**
     * دالة مساعدة اختيارية لتحديد كلاس الموديل بناءً على سياق الطلب.
     */
    protected function getOwnerModelClass(Request $request): ?string
    {
        return null;
    }
}
