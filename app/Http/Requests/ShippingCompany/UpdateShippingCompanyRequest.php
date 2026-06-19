<?php

namespace App\Http\Requests\ShippingCompany;

use App\Traits\ShippingCompany\ShippingCompanyValidationRules;
use HMsoft\Cms\Http\Requests\MyRequest;

class UpdateShippingCompanyRequest extends MyRequest
{
    use ShippingCompanyValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (isset($this->is_active)) {
            $this->merge(['is_active' => filter_var($this->is_active, FILTER_VALIDATE_BOOLEAN)]);
        }
    }

    public function rules(): array
    {
        return $this->getShippingCompanyRules('update');
    }
}
