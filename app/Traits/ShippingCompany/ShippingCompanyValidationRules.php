<?php

namespace App\Traits\ShippingCompany;

use HMsoft\Cms\Traits\Media\InteractsWithMediaRules;

trait ShippingCompanyValidationRules
{
    use InteractsWithMediaRules;

    protected function getShippingCompanyRules(string $action = 'create'): array
    {
        return match ($action) {
            'update'      => $this->getUpdateRules(),
            'bulk_delete' => $this->getDeleteRules(),
            default       => $this->getStoreRules(),
        };
    }

    private function getStoreRules(): array
    {
        return array_merge([
            'is_active'   => ['sometimes', 'boolean'],
            'sort_number' => ['sometimes', 'integer', 'min:0'], // الحقل الجديد
            'locales'     => ['required', 'array'],
            'locales.*.name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'locales.*.locale' => ['required', 'string', 'max:255'],
            'locales.*.description' => ['nullable', 'string'],
        ], $this->getSingleMediaRules('image'));
    }

    private function getUpdateRules(): array
    {
        return array_merge([
            'is_active'   => ['sometimes', 'boolean'],
            'sort_number' => ['sometimes', 'integer', 'min:0'], // الحقل الجديد
            'locales'     => ['sometimes', 'array'],
            'locales.*.name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'locales.*.locale' => ['required', 'string', 'max:255'],
            'locales.*.description' => ['nullable', 'string'],
        ], $this->getSingleMediaRules('image'));
    }

    private function getDeleteRules(): array
    {
        return [
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:shipping_companies,id'],
        ];
    }
}
