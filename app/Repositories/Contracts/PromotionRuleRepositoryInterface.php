<?php

namespace App\Repositories\Contracts;

use HMsoft\Cms\Repositories\Contracts\BaseRepositoryInterface;

interface PromotionRuleRepositoryInterface extends BaseRepositoryInterface
{

    public function bulkDelete(array $ids): bool;
}
