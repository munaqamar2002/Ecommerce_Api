<?php

namespace HMsoft\Cms\Traits\Features;


trait FeatureValidationRules
{

    public function getFeatureRules(string $case = 'store', string $prefix = '', $required = true): array
    {
        $p = $prefix ? rtrim($prefix, '.') . '.' : '';
        // $validLocales = Lang::pluck('locale')->toArray();

        $rules = [
            $p . 'image'        => ['nullable'],
            $p . 'is_active'    => ['nullable', 'boolean'],
            $p . 'sort_number'  => ['nullable', 'integer', 'min:0'],

            // $p . 'locales.*.locale'           => ['required_with:' . $p . 'locales', Rule::in($validLocales)],
            $p . 'locales.*.locale'           => ['required_with:' . $p . 'locales', 'string'],
            $p . 'locales.*.title'            => ['required_with:' . $p . 'locales', 'string', 'max:255'],
            $p . 'locales.*.content'          => ['nullable', 'string'],
        ];

        switch ($case) {
            case 'store':
                $rules[$p . 'locales'] = ['required', 'array', 'min:1'];
                break;

            case 'update':
                $rules[$p . 'locales']      = ['nullable', 'array'];
                $rules[$p . 'delete_image'] = ['nullable', 'boolean'];

                if (!empty($prefix)) {
                    $caseRules[$p . 'id'] = [$required, 'exists:features,id'];
                }
                // if (empty($prefix)) {
                //     $rules['id'] = ['required', 'exists:features,id'];
                // }
                break;
        }

        
        return $rules;
    }

    public function withFeatureValidator($validator, string $prefix = '')
    {
        $p = $prefix ? rtrim($prefix, '.') . '.' : '';
        $validator->after(function ($validator) use ($p) {
            $locales = $this->input($p . 'locales');
            if (is_array($locales)) {
                $hasTitle = collect($locales)->contains(fn($l) => !empty($l['title']));
                if (!$hasTitle) {
                    $validator->errors()->add(
                        $p . 'locales.0.title',
                        __('cms.features.validation.at_least_one_title')
                    );
                }
            }
        });
    }
}
