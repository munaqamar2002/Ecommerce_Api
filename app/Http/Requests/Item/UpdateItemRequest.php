<?php

namespace App\Http\Requests\Item;

use App\Traits\Item\ItemValidationRules;
use HMsoft\Cms\Http\Requests\MyRequest;
use HMsoft\Cms\Traits\Attributes\ValidatesCustomAttributes;
use HMsoft\Cms\Traits\Categories\CategoryValidationRules;

class UpdateItemRequest extends MyRequest
{
    use ItemValidationRules,
        ValidatesCustomAttributes,
        CategoryValidationRules;

    public function authorize(): bool
    {
        return true; // أضف منطق الصلاحيات (Permissions) هنا
    }

    public function prepareForValidation()
    {
        $booleanFields = ['manage_stock', 'is_virtual', 'is_active','is_out_of_stock'];
        foreach ($booleanFields as $field) {
            if ($this->has($field)) {
                $this->merge([
                    $field => filter_var($this->input($field), FILTER_VALIDATE_BOOLEAN),
                ]);
            }
        }
    }

    public function rules(): array
    {
        // الاختلاف الرئيسي هنا هو تمرير 'update'
        $rules = $this->getItemRules('update');
        return $rules;
    }
}
