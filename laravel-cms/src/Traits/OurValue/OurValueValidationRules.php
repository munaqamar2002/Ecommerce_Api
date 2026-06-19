<?php

namespace HMsoft\Cms\Traits\OurValue;

trait OurValueValidationRules
{
    public function ourValueRules(string $case = 'store', string $prefix = '', $required = true): array
    {
        $required = $required ? 'required' : 'nullable';
        $p = $prefix ? rtrim($prefix, '.') . '.' : '';

        // 1. Common rules
        $commonRules = [
            $p . 'is_active'   => ['nullable', 'boolean'],
            $p . 'sort_number' => ['nullable', 'integer', 'min:0'],
            $p . 'url'         => ['nullable', 'string', 'max:500'],
            $p . 'image'       => ['nullable', 'image', 'max:2048'],
            $p . 'delete_image' => ['nullable', 'boolean'],

            // Translation rules
            $p . 'locales.*.locale'           => ['required_with:' . $p . 'locales'],
            $p . 'locales.*.title'            => ['required_with:' . $p . 'locales', 'string', 'max:255'],
            $p . 'locales.*.short_content'    => ['required_with:' . $p . 'locales', 'string'],
        ];

        $caseRules = [];

        // 2. Custom rules based on the case (switch)
        switch ($case) {
            case 'store':
                $caseRules = [
                    $p . 'locales' => ['required', 'array', 'min:1'],
                ];
                break;

            case 'update':
                $caseRules = [
                    $p . 'locales' => ['nullable', 'array'],
                ];
                // If it is a CRUD update we need to request the ID
                if (!empty($prefix)) {
                    $caseRules[$p . 'id'] = [$required, 'exists:our_values,id'];
                }
                break;
        }
        // dd(array_merge($commonRules, $caseRules));
        return array_merge($commonRules, $caseRules);
    }

    public function withOurValueValidator($validator, string $prefix = '')
    {
        $p = $prefix ? rtrim($prefix, '.') . '.' : '';
        $validator->after(function ($validator) use ($p) {
            $locales = $this->input($p . 'locales');
            if (is_array($locales)) {
                $hasTitle = collect($locales)->contains(fn($l) => !empty($l['title']));
                if (!$hasTitle) {
                    $validator->errors()->add($p . 'locales.0.title', __('cms.our_value_item.at_least_one_title'));
                }
            }
        });
    }
}
