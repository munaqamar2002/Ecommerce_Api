<?php

namespace App\Http\Requests\User;

use HMsoft\Cms\Http\Requests\MyRequest;
use HMsoft\Cms\Traits\Attributes\AttributeValidationRules;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class UpdateUserProfileRequest extends MyRequest
{
    use AttributeValidationRules;

    public function rules(): array
    {
        $userId = Auth::id();

        $rules = [
            'name'     => ['sometimes', 'string', 'max:255'],
            'email'    => [
                'sometimes',
                'email',
                Rule::unique('users', 'email')->ignore($userId)
            ],
            'phone'    => [
                'sometimes',
                'string',
                Rule::unique('users', 'phone')->ignore($userId)
            ],
            'image'    => ['sometimes', 'nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'password' => ['sometimes', 'nullable', 'min:8', 'confirmed'],
        ];

        $attributeRules = $this->getAttributeValidationRules('users');

        return array_merge($rules, $attributeRules);
    }

    public function authorize(): bool
    {
        return Auth::check();
    }
}
