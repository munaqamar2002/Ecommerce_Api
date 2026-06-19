<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

class ItemJoinResource extends BaseJsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function resolveData(Request $request): array
    {
        return [
            'id' => $this->id,
            'quantity' => $this->quantity,
            'item' => $this->whenLoaded('childItem', function () use ($request) {
                return (new ItemResource($this->childItem))->toArray(request());
            }),
        ];
    }
}
