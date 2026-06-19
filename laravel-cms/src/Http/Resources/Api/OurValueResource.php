<?php

namespace HMsoft\Cms\Http\Resources\Api;

use Illuminate\Http\Request;
use HMsoft\Cms\Http\Resources\BaseJsonResource;

class OurValueResource extends BaseJsonResource
{
    public function resolveData(Request $request): array
    {
        return [
            'id'           => $this->id,
            'is_active'    => (bool) $this->is_active,
            'sort_number'  => $this->sort_number,
            'url'          => $this->url,
            'image' => $this->getMediaObject('image'),
            'translations' => $this->whenLoaded('translations', function () {
                return $this->translations;
            }),
            'title'        => $this->title,
            'short_content' => $this->short_content,
            'created_at'   => $this->created_at,
        ];
    }
}
