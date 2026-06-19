<?php

namespace App\Repositories\Contracts;

use HMsoft\Cms\Repositories\Contracts\BaseRepositoryInterface;

interface BrandRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * الحذف الجماعي للعلامات التجارية بناءً على المعرفات.
     */
    public function bulkDelete(array $ids): bool;
}