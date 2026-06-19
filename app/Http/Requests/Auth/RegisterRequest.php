<?php

namespace App\Http\Requests\Auth;

use HMsoft\Cms\Http\Requests\MyRequest;
use HMsoft\Cms\Models\Shared\Attribute;
use Illuminate\Validation\Rule;
use HMsoft\Cms\Traits\Attributes\ValidatesCustomAttributes;
use Illuminate\Contracts\Validation\Validator;

class RegisterRequest extends MyRequest
{

    use ValidatesCustomAttributes;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    public function messages()
    {
        $value = trans('auth.register.messages');
        return is_array($value) ? $value : [];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $name_validation_rule = 'regex:/^[\p{L}\s\-]+$/u';
        $rules = [
            'first_name' => ['required', 'string', 'max:255', $name_validation_rule],
            'last_name'  => ['required', 'string', 'max:255', $name_validation_rule],
            'email'      => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'mobile'     => [
                'sometimes',
                'nullable',
                'unique:users,mobile',
                'phone:INTERNATIONAL'
            ],
            'password'   => ['required', 'min:8'],
            'password_confirmation' => ['required', 'same:password'],
            'user_category_id' => ['required', Rule::exists('categories', 'id')->where('type', 'users')],
            'work'       => ['nullable', 'string', 'max:255'],
        ];

        $categoryId = $this->input('user_category_id');
        if ($categoryId) {
            $this->requiredAttributes = Attribute::where('scope', 'users')
                ->where('is_required', true)
                ->whereIn('id', function ($query) use ($categoryId) {
                    $query->select('attribute_id')
                        ->from('attribute_category')
                        ->where('category_id', $categoryId);
                })->get();
        } else {
            $this->requiredAttributes = collect([]);
        }

        $attributeRules = $this->getAttributeValidationRules('users');
        $rules = array_merge($rules, $attributeRules);
        return  $rules;
    }

    public function attributes()
    {
        $value = trans('auth.register.attributes');
        return is_array($value) ? $value : [];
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
