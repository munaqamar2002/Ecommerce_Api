<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\Api\AttributeResource;
use App\Http\Resources\ItemResource;
use HMsoft\Cms\Http\Resources\Api\SliderResource;
use HMsoft\Cms\Http\Resources\BaseJsonResource;

class CategoryResource extends BaseJsonResource
{
    public function resolveData($request)
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'sector_id' => $this->sector_id,
            'is_active' => $this->is_active,
            'sort_number' => $this->sort_number,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'image'      => $this->getMediaObject('image'),
            'translations' => $this->whenLoaded('translations', function () {
                return $this->translations;
            }),
            'items_count' => $this->whenCounted('items', $this->items_count),
            'children' => $this->whenLoaded('children', function () use ($request) {
                return $this->children->map(function ($child) use ($request) {
                    return (new CategoryResource($child))->toArray($request);
                });
            }),
            'attributes' => $this->whenLoaded('attributes', function () use ($request) {
                return $this->attributes->map(function ($attribute) use ($request) {
                    return (new AttributeResource($attribute))->toArray($request);
                })->toArray();
            }),
            'items' => $this->whenLoaded('items', function () use ($request) {
                return $this->items->map(function ($attribute) use ($request) {
                    return (new ItemResource($attribute))->toArray($request);
                })->toArray();
            }),
            'slider_data' => $this->whenLoaded('slider_data', function () {
                return (new  SliderResource($this->slider_data))->toArray(request());
            }),
        ];

        return $data;
    }
}
