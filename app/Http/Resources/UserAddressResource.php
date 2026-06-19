<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

class UserAddressResource extends BaseJsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function resolveData(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'first_name'    => $this->first_name,
            'description'   => $this->description,
            'last_name'     => $this->last_name,
            'phone'         => $this->phone,
            'city'          => $this->city,
            'address_type'  => $this->address_type,
            'location'    => [
                'latitude'  => $this->latitude,
                'longitude' => $this->longitude,
            ],
            'created_at'  => $this->created_at,
            'updated_at'  => $this->updated_at,
        ];
    }
}
