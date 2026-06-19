<?php

namespace App\Repositories\Eloquent;

use App\Models\Favorite;
use App\Repositories\Contracts\FavoriteRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class FavoriteRepository implements FavoriteRepositoryInterface
{
    //public function __construct(private readonly Favorite $model) {}

    public function toggleFavorite(int $userId, int $itemId): bool
    {
        $favorite = Favorite::where('user_id', $userId)
                            ->where('item_id', $itemId)
                            ->first();

        if ($favorite) {
            $favorite->delete();
            return false; // Removed
        } else {
            Favorite::create([
                'user_id' => $userId,
                'item_id' => $itemId
            ]);
            return true; // Added
        }
    }
}



