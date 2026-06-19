<?php

namespace App\Http\Requests;

use HMsoft\Cms\Http\Requests\MyRequest;
use HMsoft\Cms\Traits\Features\FeatureValidationRules;

class PrivacyPolicyUpdateRequest extends MyRequest
{

    use FeatureValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for the request.
     */
    public function rules(): array
    {
        $rules = [

            'image' => ['nullable'],
            'delete_image' => ['nullable', 'boolean'],
            'locales' => ['sometimes', 'array', 'min:1'],
            'locales.*.locale' => ['required_with:about.locales', 'string'],
            'locales.*.content' => ['required', 'string'],
            'locales.*.short_content' => ['nullable', 'string'],

            'features' => ['sometimes', 'array'],
        ];

        $rules = array_merge($rules, $this->getFeatureRules('update', 'features.*', false));
        return $rules;
    }
}
