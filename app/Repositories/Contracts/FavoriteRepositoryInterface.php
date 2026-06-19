<?php

namespace App\Repositories\Contracts;

use App\Models\Favorite;
use HMsoft\Cms\Repositories\Contracts\BaseRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface FavoriteRepositoryInterface
{
    //public function bulkDelete(array $ids): bool;
    public function toggleFavorite(int $userId, int $itemId): bool;
}

