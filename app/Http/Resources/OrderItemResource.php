<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

class OrderItemResource extends BaseJsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function resolveData(Request $request): array
    {
        return [
            'item_id' => $this->item_id,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'item' => $this->whenLoaded('item', function () use ($request) {
                return (new ItemResource($this->item))->toArray($request);
            }),
        ];
    }
}
