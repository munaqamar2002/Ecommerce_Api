<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\BaseJsonResource;

class UserResource extends BaseJsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function resolveData($request)
    {
        // return $this->resource->toArray($request);
        $data = [
            'id' => $this->id,
            'type' => $this->type,
            'is_blacklist' => $this->is_blacklist,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'status' => $this->status,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'work' => $this->work,
            'two_fa_enabled' => $this->two_fa_enabled,
            'two_fa_type' => $this->two_fa_type,
            'user_category_id' => $this->user_category_id,
            'price_category_id' => $this->price_category_id,
            'user_category' => $this->whenLoaded('userCategory', function () {
                return (new CategoryResource($this->userCategory))->toArray(request());
            }),
            'price_category' => $this->whenLoaded('priceCategory', function () {
                return (new CategoryResource($this->priceCategory))->toArray(request());
            }),
            'addresses' => $this->whenLoaded('addresses', function () {
                return UserAddressResource::collection($this->whenLoaded('addresses'));
            }),
            'image' => $this->getMediaObject('image'),
            'attribute_values' => $this->whenLoaded('attributeValues', function () {
                return $this->formatAndGroupAttributeValues($this->resource);
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
        return $data;
    }
}
