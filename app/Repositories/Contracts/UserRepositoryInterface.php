<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use HMsoft\Cms\Repositories\Contracts\BaseRepositoryInterface;

interface UserRepositoryInterface extends BaseRepositoryInterface
{

    public function syncImage(User $user, $file = null, bool $delete = false): User;

    public function bulkDelete(array $ids): bool;
}
