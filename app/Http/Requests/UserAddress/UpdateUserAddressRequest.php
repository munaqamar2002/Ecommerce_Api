<?php

namespace App\Http\Requests\UserAddress;

use App\Traits\UserAddress\UserAddressValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserAddressRequest extends FormRequest
{
    use UserAddressValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->getUpdateRules();
    }

    public function messages(): array
    {
        return [
            'name.required'        => 'اسم العنوان مطلوب.',
            'description.required' => 'وصف العنوان مطلوب.',
            'latitude.between'     => 'خط العرض يجب أن يكون بين -90 و 90.',
            'longitude.between'    => 'خط الطول يجب أن يكون بين -180 و 180.',
        ];
    }
}
