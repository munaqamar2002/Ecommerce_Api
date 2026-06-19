<?php

namespace App\Http\Requests\User;

use HMsoft\Cms\Http\Requests\MyRequest;
use App\Traits\User\UserValidationRules;
use Illuminate\Contracts\Validation\Validator;

class UpdateUserRequest extends MyRequest
{
    use UserValidationRules;

    public function rules(): array
    {
        return $this->getUserRules('update');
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
