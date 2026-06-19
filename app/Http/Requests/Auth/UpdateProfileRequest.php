<?php

namespace App\Http\Requests\User;

use HMsoft\Cms\Http\Requests\MyRequest;
use App\Traits\User\UserValidationRules;
use Illuminate\Contracts\Validation\Validator;

class UpdateProfileRequest extends MyRequest
{
    use UserValidationRules;

    public function rules(): array
    {
        $rules = $this->getUserRules('update');
        // remove status  & type & user_category_id & price_category_id
        unset($rules['status']);
        unset($rules['type']);
        unset($rules['is_blacklist']);
        unset($rules['user_category_id']);
        unset($rules['price_category_id']);
        return $rules;
    }
    public function withValidator($validator)
    {
        $this->withCustomAttributesValidator($validator);
    }

    protected function failedValidation(Validator $validator)
    {
        $this->failedCustomAttributesValidation($validator);
    }
}
