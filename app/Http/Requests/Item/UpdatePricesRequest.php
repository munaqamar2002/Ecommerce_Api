<?php

namespace App\Http\Requests\Item;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePricesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => 'sometimes|nullable|exists:categories,id',
            'items_ids' => 'nullable|array',
            'items_ids.*' => 'exists:items,id',
            'price' => 'sometimes|array',
            'price.value' => 'required_with:price|numeric',
            'price.type' => 'required_with:price|in:fixed,percentage',
            'tiered_prices' => 'sometimes|array',
            'tiered_prices.*.price_category_id' => 'required_with:tiered_prices|exists:categories,id',
            'tiered_prices.*.price' => 'required_with:tiered_prices|numeric',
            'tiered_prices.*.price_type' => 'required_with:tiered_prices|in:fixed,percentage',


            'attributes'               => ['sometimes', 'array'],
            'attributes.*.id'          => ['required', 'string', 'starts_with:attribute_'],
            'attributes.*.filterFns'   => ['required', 'string'],
            'attributes.*.value'       => [],
            // 'attributes.*.value'       => ['present'],
        ];
    }
}
