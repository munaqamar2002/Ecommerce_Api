<?php

namespace App\Traits\Item;

use App\Enums\ItemDiscountTypeEnum;
use App\Models\Item\Item;
use Illuminate\Validation\Rule;
use HMsoft\Cms\Traits\Categories\CategoryValidationRules;
use HMsoft\Cms\Traits\Attributes\ValidatesCustomAttributes;
use HMsoft\Cms\Traits\Slider\SliderValidationRules;

trait ItemValidationRules
{
    use CategoryValidationRules, ValidatesCustomAttributes, SliderValidationRules;
    /**
     * Get the base validation rules for an Item.
     *
     * @param string $method 'create' or 'update'
     * @return array
     */
    protected function getItemRules(string $method): array
    {

        $baseRules = [
            // == Base Item Details ==
            'sku' => [
                'nullable',
                'sometimes',
                'string',
                'max:100',
                Rule::unique('items', 'sku')->ignore($this->route('item'))
            ],

            'price' => [
                'numeric',
                'min:0'
            ],

            'stock_quantity' => [
                'nullable',
                'sometimes',
                'integer',
                'min:0',
                'required_if:manage_stock,true',
            ],

            'minimum_order_qty' => [
                'nullable',
                'sometimes',
                'integer',
                'min:1',
            ],

            'brand_id' => [
                'nullable',
                'sometimes',
                'integer',
                'exists:brands,id',
            ],

            'category_id' => [
                'nullable',
                'sometimes',
                'integer',
                Rule::exists('categories', 'id')->where('type', 'items'),
            ],

            'manage_stock' => ['boolean', 'sometimes'],
            'is_out_of_stock' => ['sometimes'],
            'is_virtual' => ['boolean', 'sometimes'],
            'is_active' => ['boolean', 'sometimes'],
            'is_resent' => ['boolean', 'sometimes'],
            'is_featured' => ['boolean', 'sometimes'],
            'is_best_selling' => ['boolean', 'sometimes'],
            'sort_number' => ['nullable', 'sometimes'],

            'discount' => ['sometimes'],

            'slider_data' => ['sometimes'],

            'discount_type' => ['required_with:discount', Rule::enum(ItemDiscountTypeEnum::class)],

            'from_time' => [
                'nullable',
                'sometimes',
                'date',
            ],
            'to_time' => [
                'nullable',
                'sometimes',
                'date',
            ],

            // == Locales ==
            'locales.*.locale' => 'required|string',
            'locales.*.title' => 'nullable|string|max:255',
            'locales.*.short_content' => 'nullable|string',
            'locales.*.content' => 'nullable|string',
            'locales.*.meta_title' => 'nullable|string|max:255',
            'locales.*.meta_description' => 'nullable|string',
            'locales.*.meta_keywords' => 'nullable|string',
            'locales.*.slug' => 'nullable|string|max:255',
        ];



        $methodRules = [];

        switch ($method) {

            case 'create':
                $methodRules = [
                    'type' => 'required|in:simple,variable,digital,service,grouped,bundled',
                    'price' => array_merge(
                        [Rule::requiredIf(
                            fn() =>
                            in_array($this->input('type'), ['simple', 'digital', 'service', 'bundled'])
                        )],
                        $baseRules['price']
                    ),
                    'locales' => 'required|array|min:1',
                ];
                break;

            case 'update':
                $methodRules = [
                    'type' => 'sometimes|in:simple,variable,digital,service,grouped,bundled',

                    'price' => array_merge(
                        ['sometimes'],
                        $baseRules['price']
                    ),
                    'locales' => 'sometimes|array|min:1',
                ];
                break;
        }


        return array_merge(
            $baseRules,
            $methodRules,
            $this->getCategoryIdsValidationRules('items', 'category_ids'),
            $this->getPricingValidationRules(),
            $this->getECommerceValidationRules(),
            $this->getAttributeValidationRules(resolve(Item::class)->getMorphClass()),
            $this->sliderRules(case: 'store', prefix: 'slider_data', mediaRequired: false, required: false)
        );
    }

    /**
     * Get validation rules for complex e-commerce relationships.
     *
     * @return array
     */
    protected function getECommerceValidationRules(): array
    {
        $itemId = $this->route('item')?->id;

        return [
            'bundle_components' => [
                Rule::requiredIf(fn() => in_array($this->input('type'), ['bundled', 'grouped'])),
                'array',
                'min:1'
            ],
            'bundle_components.*.child_item_id' => [
                'required_with:bundle_components',
                'integer',
                'exists:items,id',
                'not_in:' . ($itemId ?? 0)
            ],
            'bundle_components.*.quantity' => 'required_with:bundle_components|integer|min:1',

            'tiered_prices' => 'nullable|array',
            'tiered_prices.*.user_category_id' => [
                'sometimes',
                Rule::exists('categories', 'id')->where('type', 'users')
            ],
            'tiered_prices.*.price_category_id' => [
                'required',
                Rule::exists('categories', 'id')->where('type', 'price')
            ],
            'tiered_prices.*.price' => 'required|numeric|min:0',

            'relationships' => 'nullable|array',
            'relationships.*.related_item_id' => [
                'required',
                'integer',
                'exists:items,id',
                'not_in:' . ($itemId ?? 0)
            ],
            'relationships.*.type' => 'required|in:related,upsell,cross_sell',
        ];
    }


    protected function getPricingValidationRules(): array
    {
        return [
            'tiered_prices' => 'nullable|array',
            // 'tiered_prices.*.user_category_id' => [
            //     'required',
            //     Rule::exists('categories', 'id')->where('type', 'users')
            // ],
            'tiered_prices.*.price_category_id' => [
                'required',
                Rule::exists('categories', 'id')->where('type', 'price')
            ],
            'tiered_prices.*.price' => 'required|numeric|min:0',
            'tiered_prices.*.price_type' => 'required|in:fixed,percentage',
        ];
    }
}
