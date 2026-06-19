<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationResource extends BaseJsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function resolveData(Request $request)
    {

        $userId = Auth::id();


        // $isRead = $this->fcmTokens->where('user_id', $userId)->contains(function ($token) {
        //     return (bool) $token->pivot->is_read;
        // });

        // Look into the "users" relation to extract the pivot data for the current user
        //$isRead = false;

        // If the query was loaded with pivot data for this specific user
        // $userPivot = $this->users->where('id', $userId)->first();
        // if ($userPivot && $userPivot->pivot) {
        //     $isRead = (bool) $userPivot->pivot->is_read;
        // }


        return [
            'id'            => $this->id,
            'title'         => $this->title,
            'body'          => $this->body,
            'type'          => $this->type,
            'extra_data'    => $this->extra_data, // Automatically decoded by Model casts
            'resource_id'   => $this->resource_id,
            'resource_type' => $this->resource_type,
            'is_read'       => $this->is_read,
            'created_at'    => $this->created_at,
            'human_time'    => $this->created_at?->diffForHumans(),
        ];
    }
}
