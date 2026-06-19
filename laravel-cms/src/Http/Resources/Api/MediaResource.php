<?php

namespace HMsoft\Cms\Http\Resources\Api;

use HMsoft\Cms\Http\Resources\BaseJsonResource;

class MediaResource extends BaseJsonResource
{
    /**
     * Transform the media model into an array.
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function resolveData(): array
    {
        return [
            'id'          => $this->id,
            'url'         => $this->file_url,
            'file_name'   => $this->file_name,
            'file_type'   => $this->file_type,
            'media_type'  => $this->media_type,
            'is_default'  => (bool) $this->is_default,
            'sort_number' => $this->sort_number,
            'translations' => $this->whenLoaded('translations', function () {
                return $this->translations;
            }),
        ];
    }
}
