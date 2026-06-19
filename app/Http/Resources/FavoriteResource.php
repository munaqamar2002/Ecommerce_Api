<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

class FavoriteResource extends BaseJsonResource
{
    public function resolveData(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'item_id' => $this->item_id,
            'item' => $this->whenLoaded('item', function () use ($request) {
                return (new ItemResource($this->item))->toArray($request);
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

        ];
    }
}

