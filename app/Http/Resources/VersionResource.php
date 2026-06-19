<?php

namespace App\Http\Resources\Api;

use HMsoft\Cms\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

class VersionResource extends BaseJsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function resolveData(Request $request)
    {

        return [
            'id' => $this->id,
            'key' => $this->key,
            'version' => $this->version,
            'name' => $this->name,
            'url' => $this->url,
        ];

        return $data;
    }
}
