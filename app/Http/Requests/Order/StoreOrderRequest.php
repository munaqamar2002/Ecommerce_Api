<?php

namespace App\Http\Requests\Order;

use App\Enums\{PaymentMethodEnum, DeliveryMethodEnum};
use HMsoft\Cms\Http\Requests\MyRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends MyRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        if ($this->user() && !$this->has('user_id')) {
            $this->merge([
                'user_id' => $this->user()->id,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            //  Header:
            'user_id' => ['required', 'exists:users,id'],
            //'item_id' => ['required', 'exists:items,id'],
            // 'shipping_company_id' => ['nullable', 'exists:shipping_companies,id'],
            'shipping_company_id' => ['sometimes',  'required_if:delivery_method,' . DeliveryMethodEnum::SHIPPING->value, 'exists:shipping_companies,id',],
            'address' => ['required_if:delivery_method,' . DeliveryMethodEnum::SHIPPING->value,  'sometimes'],
            //'price' => ['required', 'numeric', 'min:0'],
            //'delivery_fee' => ['sometimes', 'numeric', 'min:0'],
            //'quantity' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::enum(PaymentMethodEnum::class)],
            'delivery_method' => ['required', Rule::enum(DeliveryMethodEnum::class)],


            //Body:
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
        ];
    }
}
