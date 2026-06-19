<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\BaseJsonResource;

class ShippingCompanyResource extends BaseJsonResource
{
    public function resolveData($request)
    {
        return [
            'id' => $this->id,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'sort_number' => $this->sort_number,
            'image' => $this->getMediaObject('image'),
            'translations' => $this->whenLoaded('translations'),
        ];
    }
}
