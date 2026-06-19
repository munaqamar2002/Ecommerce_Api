<?php

namespace HMsoft\Cms\Repositories\Contracts;

use HMsoft\Cms\Repositories\Contracts\BaseRepositoryInterface;


interface SliderRepositoryInterface extends BaseRepositoryInterface
{
    public function bulkDelete(array $ids): bool;
}
