<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\BaseJsonResource;

class PromotionRuleScopeResource extends BaseJsonResource
{
    /**
     * تحويل مورد النطاق إلى مصفوفة بيانات.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function resolveData($request): array
    {
        return [
            'id'                => $this->id,
            'promotion_rule_id' => $this->promotion_rule_id,

            // نوع النطاق (category, brand, item, user_category)
            'scope_type'        => $this->scope_type,

            // المعرف الخاص بالهدف (مثلاً معرف القسم)
            'scope_id'          => (int) $this->scope_id,

            // هل هذا النطاق هو "استثناء" (Exclusion)؟
            'is_exclusion'      => (bool) $this->is_exclusion,

            // يمكنك إضافة بيانات الهدف المحددة إذا كانت محملة (اختياري)
            'target_details'    => $this->when($this->relationLoaded('target'), function () {
                // هنا يمكن إرجاع اسم القسم أو الماركة إذا قمت بتعريف علاقة morph في المودل
                return [
                    'id' => $this->scope_id,
                    // 'name' => $this->target?->title, 
                ];
            }),
        ];
    }
}
