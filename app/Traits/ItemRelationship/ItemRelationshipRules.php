<?php

namespace App\Traits\ItemRelationship;

use Illuminate\Validation\Rule;

trait ItemRelationshipValidationRules
{
    /**
     * القواعد الأساسية للتحقق من علاقات المنتجات.
     * * @param int|null $itemId معرف المنتج الأساسي لضمان عدم الارتباط الذاتي.
     * @return array
     */
    public function itemRelationshipRules($itemId = null): array
    {
        return [
            // معرف المنتج المرتبط: يجب أن يكون موجوداً في جدول المنتجات
            'related_item_id' => [
                'required',
                'exists:items,id',
                // [DX] منع المنتج من الارتباط بنفسه (Self-relation prevention)
                function ($attribute, $value, $fail) use ($itemId) {
                    if ($itemId && $value == $itemId) {
                        $fail(app(\HMsoft\Cms\Support\CmsLang::class)->translate('cms.messages.cannot_relate_to_self'));
                    }
                },
            ],

            // نوع العلاقة: يجب أن يكون ضمن الأنواع المدعومة في الـ Migration والـ Enum
            'type' => [
                'required',
                Rule::in(['related', 'upsell', 'cross_sell']),
            ],

            // رقم الترتيب
            'sort_number' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * قواعد التحقق للعمليات الجماعية (Bulk Store).
     */
    public function itemRelationshipBulkRules($itemId = null): array
    {
        return [
            'type' => ['required', Rule::in(['related', 'upsell', 'cross_sell'])],
            'related_item_ids' => ['required', 'array', 'min:1'],
            'related_item_ids.*' => [
                'required',
                'exists:items,id',
                function ($attribute, $value, $fail) use ($itemId) {
                    if ($itemId && $value == $itemId) {
                        $fail(app(\HMsoft\Cms\Support\CmsLang::class)->translate('cms.messages.cannot_relate_to_self'));
                    }
                },
            ],
        ];
    }
}