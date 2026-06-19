<?php

namespace App\Repositories\Contracts;

use HMsoft\Cms\Repositories\Contracts\BaseRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

interface NotificationRepositoryInterface extends BaseRepositoryInterface
{
    public function deleteForUser(Model $model, int $userId): bool;

    public function read(string $notificationId, int $userId): int;

    public function readAll(int $userId): int;

}
