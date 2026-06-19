<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\Api\CategoryResource;
use HMsoft\Cms\Http\Resources\BaseJsonResource;

class TieredPricesResource extends BaseJsonResource
{
    public function resolveData($request)
    {
        return [
            'id' => $this->id,
            'price' => $this->price,
            'price_type' => $this->price_type,
            'user_category_id' => $this->user_category_id,
            'price_category_id' => $this->price_category_id,
            "user_category" => $this->whenLoaded('userCategory', function () {
                return (new CategoryResource($this->userCategory))->toArray(request());
            }, null),
            "price_category" => $this->whenLoaded('priceCategory', function () {
                return (new CategoryResource($this->priceCategory))->toArray(request());
            }, null),
        ];
    }
}
