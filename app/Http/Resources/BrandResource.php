<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\Api\SliderResource;
use HMsoft\Cms\Http\Resources\BaseJsonResource;

class BrandResource extends BaseJsonResource
{
    public function resolveData($request)
    {
        return [
            'id' => $this->id,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'sort_number' => $this->sort_number,
            'image' => $this->getMediaObject('image'), // يستخدم الدالة الذكية التي طورناها سابقاً
            'translations' => $this->whenLoaded('translations'),
            'items_count' => $this->whenCounted('items'),
            'slider_data' => $this->whenLoaded('slider_data', function () {
                return (new  SliderResource($this->slider_data))->toArray(request());
            }),
        ];
    }
}
