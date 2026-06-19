<?php

namespace App\Repositories\Contracts;

use App\Models\Item\Item;
use App\Models\{User , Rating};


interface RatingRepositoryInterface
{
    public function createOrUpdate(Item $item, User $user, array $data): Rating;
}
