<?php

namespace HMsoft\Cms\Traits\Media;

use HMsoft\Cms\Rules\FileOrUrl;
use Illuminate\Validation\Rule;

trait InteractsWithMediaRules
{


    /**
     * قواعد التحقق المشتركة للميديا والبيانات الوصفية
     */
    protected function getMediaMetadataRules(string $prefix = 'media.*.'): array
    {
        return [
            // التحقق من مصفوفة التراجم لكل ملف
            $prefix . 'locales' => 'nullable|array',
            $prefix . 'locales.*.locale' => [
                'required_with:' . $prefix . 'locales',
                'string',
                // التحقق من أن اللغة مدعومة في النظام
                Rule::in(config('cms.supported_locales', ['ar', 'en']))
            ],
            $prefix . 'media_type' => 'nullable|string',
            $prefix . 'locales.*.title' => 'nullable|string|max:255',
            $prefix . 'locales.*.alt' => 'nullable|string|max:500',
            $prefix . 'locales.*.short_description' => 'nullable|string',
        ];
    }


    protected function getSingleMediaRules(string $field = 'image', int|null $maxSize = null): array
    {
        return [
            $field           => is_null($maxSize) ? ['sometimes', new FileOrUrl,'nullable'] : ['sometimes', 'nullable', new FileOrUrl, "max:$maxSize"],
            "delete_$field"  => ['sometimes', 'boolean'],
        ];
    }

    protected function getGalleryRules(string $field = 'gallery'): array
    {
        return [
            $field              => ['sometimes', 'array'],
            "$field.*.file"     => ['required', new FileOrUrl],
            "$field.*.sort"     => ['sometimes', 'integer', 'min:0'],
            "deleted_{$field}_ids" => ['sometimes', 'array'],
        ];
    }
}
