<?php

namespace App\Http\Requests\User;

use App\Traits\User\UserValidationRules;
use HMsoft\Cms\Http\Requests\MyRequest;

class UpdateAllUserRequest extends MyRequest
{
    use UserValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = $this->all();
        foreach ($data as $index => $item) {
            $booleanFields = ['is_active', 'delete_image', 'is_blacklist'];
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
        $singleRules = $this->getUserRules('update');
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
