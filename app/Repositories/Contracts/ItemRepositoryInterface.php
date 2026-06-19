<?php

namespace App\Repositories\Contracts;

use App\Models\Item\Item;
use HMsoft\Cms\Repositories\Contracts\BaseRepositoryInterface;

interface ItemRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param Item $item
     * @param array $downloadItemIds
     * @return void
     */
    public function attachDownloads(Item $item, array $downloadItemIds): void;

    public function syncIcon(Item $item, $file = null, bool $delete = false): Item;

    public function addMediaGallery(Item $item, array $data): \Illuminate\Database\Eloquent\Collection;

    public function bulkUpdatePrices(array $data): void;

    public function bulkDelete(array $ids): bool;
}
