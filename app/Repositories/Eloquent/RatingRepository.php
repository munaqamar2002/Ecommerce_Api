<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\RatingRepositoryInterface;
use App\Models\Item\Item;
use App\Models\Rating;
use App\Models\User;

class RatingRepository implements RatingRepositoryInterface
{
    public function createOrUpdate(Item $item, User $user, array $data): Rating
    {
        return $item->ratings()->updateOrCreate(
            [
                'user_id' => $user->id,
            ],
            [
                'rating' => $data['rating'],
                'review' => $data['review'] ?? null,
            ]
        );
    }
}
