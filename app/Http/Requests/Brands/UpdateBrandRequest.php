<?php

namespace App\Http\Requests\Brands;

use App\Traits\Brands\BrandValidationRules;
use HMsoft\Cms\Http\Requests\MyRequest;

class UpdateBrandRequest extends MyRequest
{
    use BrandValidationRules;

    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        if (isset($this->is_active)) {
            $this->merge(['is_active' => filter_var($this->is_active, FILTER_VALIDATE_BOOLEAN)]);
        }
    }

    public function rules(): array
    {
        return $this->getBrandRules('update');
    }
}