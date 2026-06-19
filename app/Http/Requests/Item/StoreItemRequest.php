<?php

namespace App\Http\Requests\Item;

use App\Traits\Item\ItemValidationRules;
use HMsoft\Cms\Http\Requests\MyRequest;

class StoreItemRequest extends MyRequest
{
    use ItemValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation()
    {
        $booleanFields = ['manage_stock', 'is_virtual', 'is_active', 'is_out_of_stock'];
        foreach ($booleanFields as $field) {
            if ($this->has($field)) {
                $this->merge([
                    $field => filter_var($this->input($field), FILTER_VALIDATE_BOOLEAN),
                ]);
            }
        }
        if (!$this->has('is_virtual')) {
            $isVirtual = in_array($this->input('type'), ['digital', 'service']);
            $this->merge(['is_virtual' => $isVirtual]);
        } else {
            $this->merge([
                'is_virtual' => filter_var($this->input('is_virtual'), FILTER_VALIDATE_BOOLEAN)
            ]);
        }
    }

    public function rules(): array
    {
        $rules = $this->getItemRules('create');

        return array_merge(
            $rules,
        );
    }
}
