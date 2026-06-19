<?php

namespace HMsoft\Cms\Http\Requests\Features;

use HMsoft\Cms\Http\Requests\MyRequest;
use HMsoft\Cms\Models\Shared\Feature;
use HMsoft\Cms\Traits\Features\FeatureValidationRules;

class UpdateAllFeatureRequest extends MyRequest
{
    use FeatureValidationRules;

    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
    {

        // $singleRules = $this->getFeatureRules('update');
        // $tableName = resolve(Feature::class)->getTable();
        // $rulesForAll = [
        //     '*' => ['required', 'array'],
        //     '*.id' => ['required', 'integer', 'exists:' . $tableName . ',id'],
        // ];

        // foreach ($singleRules as $field => $rule) {
        //     $rulesForAll['*.' . $field] = $rule;
        // }

        // return $rulesForAll;

        return [
            'features'=>['required'],
            'features.*.id' => ['required','exists:features,id'],
            'features.*.image' => ['nullable'],
            'features.*.is_active'    => ['nullable', 'boolean'],
            'features.*.sort_number' => ['nullable', 'integer', 'min:0'],
            'features.*.locales' => ['sometimes', 'array'],
            'features.*.locales.*.locale' => ['required_with:*.locales'],
            'features.*.locales.*.title' => ['nullable'],
            'features.*.locales.*.content' => ['nullable'],
        ];
    }
}
