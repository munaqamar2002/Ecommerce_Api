<?php

namespace App\Repositories\Contracts;

use App\Models\Item\{Item, ItemAddon};
use Illuminate\Database\Eloquent\Model;

interface ItemAddonRepositoryInterface
{
    public function store(Item $item, array $data): Model;

    public function update(ItemAddon $addon, array $data): Model;

    public function delete(ItemAddon $addon): bool;
}
