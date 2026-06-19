<?php

namespace App\Repositories\Eloquent;

use App\Models\Notification;
use App\Models\FcmToken;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;

class NotificationRepository implements NotificationRepositoryInterface
{
    public function __construct(
        private readonly Notification $model,
    ) {}

    public function store(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            return $this->model->create($data);
        });
    }

    public function show(Model $model): Model
    {
        return $model->load([
            'users',
        ]);
    }

    public function updateStatus(Model $model, array $data): Model
    {
        $model->update($data);
        return $model->refresh();
    }

    public function update(Model $model, array $data): Model
    {
        $updateData = Arr::except($data, []);

        return DB::transaction(function () use ($model, $updateData) {
            $model->update($updateData);
            return $model->refresh();
        });
    }

    public function delete(Model $model): bool
    {
        $model->delete();
        return true;
    }

    public function destroy(Model $model): bool
    {
        $model->forceDelete();
        return true;
    }

    /**
     * Delete a notification ONLY for a specific user (Removes Pivot records).
     */
    public function deleteForUser(Model $model, int $userId): bool
    {
        DB::table('user_notification')
            ->where('notification_id', $model->id)
            ->where('user_id', $userId)
            ->delete();

        return true;
    }

    /**
     * Mark a single notification as read for a specific user
     */
    public function read(string $notificationId, int $userId): int
    {
        return DB::table('user_notification')
            ->where('user_id', $userId)
            ->where('notification_id', $notificationId)
            ->update(['is_read' => true]);
    }

    /**
     * Mark all notifications as read for a specific user
     */
    public function readAll(int $userId): int
    {
        return DB::table('user_notification')
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }
}
