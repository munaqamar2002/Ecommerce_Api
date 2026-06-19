<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\BaseJsonResource;
use HMsoft\Cms\Http\Resources\Api\AttributeOptionResource;
use Illuminate\Http\Request;

class ItemVariationResource extends BaseJsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function resolveData(Request $request): array
    {
        $defaultImageFromConfig = config("app.web_config.default_item_image");

        return [
            'id' => $this->id,
            'price' => $this->price,
            'sku' => $this->sku,
            'stock_quantity' => $this->stock_quantity,
            'manage_stock' => $this->manage_stock,
            'is_active' => $this->is_active,

            'attribute_options' => $this->whenLoaded('attributeOptions', function () use ($request) {
                return $this->attributeOptions->map(function ($item) use ($request) {
                    return (new AttributeOptionResource($item))->toArray(request());
                });
            }),
            'image_url' => $this->whenLoaded('media', function () use ($defaultImageFromConfig) {
                $defaultImage = collect($this->media)->where('is_default', true)->first();
                return $defaultImage ? $defaultImage->file_url : $defaultImageFromConfig;
            }),
            'images' => $this->whenLoaded('media', function () {
                return collect($this->media)->sortBy('sort_number')?->map(function ($medium) {
                    return [
                        'id' => $medium->id,
                        'image_url' => $medium->file_url,
                        'is_default' => $medium->is_default,
                        'sort_number' => $medium->sort_number,
                    ];
                })->all();
            }),
            'image_urls' => $this->whenLoaded('media', function () {
                return collect($this->media)->sortBy('sort_number')?->map(function ($medium) {
                    return $medium->file_url;
                })->all();
            }),
            'image' => $this->whenLoaded('media', function () {
                return collect($this->media)->where('is_default', true)?->map(function ($medium) {
                    return [
                        'id' => $medium->id,
                        'image_url' => $medium->file_url,
                        'is_default' => $medium->is_default,
                        'sort_number' => $medium->sort_number,
                    ];
                })->first();
            }),
        ];
    }
}
