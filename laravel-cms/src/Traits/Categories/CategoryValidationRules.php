<?php

namespace HMsoft\Cms\Traits\Categories;

use HMsoft\Cms\Traits\Media\InteractsWithMediaRules;
use Illuminate\Validation\Rule;

trait CategoryValidationRules
{
    use InteractsWithMediaRules;

    /**
     * جلب قواعد التحقق بناءً على نوع العملية
     */
    protected function getCategoryRules(string $action = 'create'): array
    {
        switch ($action) {
            case 'update':
                return $this->getUpdateRules();

            case 'delete':
            case 'bulk_delete':
                return $this->getDeleteRules();

            case 'create':
            case 'store':
            default:
                return $this->getStoreRules();
        }
    }

    /**
     * قواعد الإنشاء (Store)
     */
    private function getStoreRules(): array
    {
        return array_merge([
            'type' => [],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sector_id' => ['sometimes', 'nullable', 'integer', 'exists:sectors,id'],
            'is_active' => ['sometimes', 'boolean'],
            'locales'   => ['required', 'array'],
            'sort_number' => ['sometimes', 'integer', 'min:0'],
            'locales.*.title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'locales.*.locale' => ['required', 'string'],
            'locales.*.description' => ['nullable', 'string'],
        ], $this->getSingleMediaRules('image')); //
    }

    /**
     * قواعد التحديث (Update)
     */
    private function getUpdateRules(): array
    {
        $rules = [
            'type' => [],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sector_id' => ['sometimes', 'nullable', 'integer', 'exists:sectors,id'],
            'is_active' => ['sometimes', 'boolean'],
            'locales'   => ['sometimes', 'array'],
            'sort_number' => ['sometimes', 'integer', 'min:0'],
            'locales.*.title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'locales.*.locale' => ['required', 'string'],
        ];

        // منع التصنيف من أن يكون أباً لنفسه
        if ($categoryId = $this->route('category')) {
            $rules['parent_id'][] = 'not_in:' . $categoryId;
        }

        return array_merge($rules, $this->getSingleMediaRules('image'));
    }

    /**
     * قواعد الحذف (خاصة الحذف الجماعي)
     */
    private function getDeleteRules(): array
    {
        return [
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:categories,id'],
        ];
    }
    /**
     * جلب قواعد التحقق لمصفوفة من معرفات الأقسام (IDs).
     * مفيد جداً عند ربط المنتجات أو التدوينات بأقسام متعددة.
     * * @param string|null $type نوع القسم (اختياري) للفلترة
     * @param string $prefix اسم الحقل في الـ Request (مثل category_ids)
     * @return array
     */
    public function getCategoryIdsValidationRules(string|null $type, string $prefix): array
    {
        return [
            $prefix => ['sometimes', 'array'],
            $prefix . '.*' => [
                'integer',
                Rule::exists('categories', 'id')->when($type, fn($q) => $q->where('type', $type))
            ],
        ];
    }
}
