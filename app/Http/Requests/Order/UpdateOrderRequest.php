<?php

namespace App\Http\Requests\Order;

use App\Enums\{PaymentMethodEnum, DeliveryMethodEnum};
use HMsoft\Cms\Http\Requests\MyRequest;
use Illuminate\Validation\Rule;

class UpdateOrderRequest extends MyRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Get the order ID from the route. 
        $orderId = $this->route('order') ? $this->route('order')->id : null;
        $rules = [
            'delivery_fee' => ['sometimes', 'numeric', 'min:0'],
            'shipping_company_id' => ['nullable', 'exists:shipping_companies,id'],
            'reference_number' => [
                'required_if:payment_method,sham_cash',
                'nullable',
                'string',
                'max:255',
                Rule::unique('orders', 'reference_number')->ignore($orderId),
            ],
            'is_accepted' => ['sometimes', 'boolean'],

        ];
        return $rules;
    }
}
