<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\BaseJsonResource;

class PromotionRuleResource extends BaseJsonResource
{
    /**
     * تحويل المورد إلى مصفوفة بيانات.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function resolveData($request): array
    {
        return [
            'id'                   => $this->id,
            'title'                => $this->title,
            'description'          => $this->description,

            // الشروط
            'min_spend'            => (float) $this->min_spend,
            'min_item_count'       => (int) $this->min_item_count,

            'benefit_target'       => $this->benefit_target, // subtotal أو shipping
            'benefit_type'         => $this->benefit_type,   // fixed أو percentage
            'benefit_value'        => (float) $this->benefit_value,
            'max_discount_amount'  => $this->max_discount_amount ? (float) $this->max_discount_amount : null,

            // منطق التطبيق والحدود
            'apply_to'             => $this->apply_to,
            'usage_limit_total'    => $this->usage_limit_total,
            'usage_limit_per_user' => $this->usage_limit_per_user,
            'priority'             => (int) $this->priority,
            'is_stackable'         => (bool) $this->is_stackable,
            'is_active'            => (bool) $this->is_active,

            // التوقيت
            'start_date'           => $this->start_date,
            'end_date'             => $this->end_date,

            // العلاقات
            'scopes'               => $this->whenLoaded('scopes', function () use ($request) {
                return $this->scopes->map(
                    function ($item) use ($request) {
                        (new PromotionRuleScopeResource($item))->toArray($request);
                    }
                );
            }),
            'translations'               => $this->whenLoaded('translations', function () {
                return $this->translations;
            }),
            'usages_count'         => $this->whenCounted('usages', null),

            'created_at'           => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'           => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
