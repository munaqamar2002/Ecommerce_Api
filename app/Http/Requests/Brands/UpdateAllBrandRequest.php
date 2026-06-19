<?php

namespace App\Http\Requests\Brands;

use App\Traits\Brands\BrandValidationRules;
use HMsoft\Cms\Http\Requests\MyRequest;

class UpdateAllBrandRequest extends MyRequest
{
    use BrandValidationRules;

    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $data = $this->all();
        foreach ($data as $index => $item) {
            $booleanFields = ['is_active', 'delete_image'];
            foreach ($booleanFields as $field) {
                if (isset($item[$field])) {
                    $data[$index][$field] = filter_var($item[$field], FILTER_VALIDATE_BOOLEAN);
                }
            }
        }
        $this->merge($data);
    }

    public function rules(): array
    {
        $singleRules = $this->getBrandRules('update');
        $rulesForAll = [
            '*' => ['required', 'array'],
            '*.id' => ['required', 'integer'],
        ];

        foreach ($singleRules as $field => $rule) {
            $rulesForAll['*.' . $field] = $rule;
        }

        return $rulesForAll;
    }
}