<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;
use HMsoft\Cms\Facades\CmsResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationRepositoryInterface $repo,
    ) {}

    /**
     * Get user's notifications with dynamic filtering and sorting
     */
    public function index(Request $request)
    {
        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: Notification::class,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query, $option) {
                $userId = Auth::id();

                // Filter notifications attached to this user in the user_notification table
                $query->whereHas('users', function ($q) use ($userId) {
                    $q->where('user_notification.user_id', $userId);
                });

                // Eager Load the user pivot to extract "is_read" for the Resource
                $query->with(['users' => function ($q) use ($userId) {
                    $q->where('user_notification.user_id', $userId);
                }]);
            },
        );

        // Map through the resource and apply dynamic fields
        $result['data'] = collect($result['data'])->map(function ($item) {
            return (new NotificationResource($item))->withFields(request()->get('fields'));
        })->all();


        return CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination'],
        );
    }

    /**
     * Show a specific notification
     */
    public function show(string $id)
    {
        $userId = Auth::id();

        $notification = Notification::whereHas('users', function ($q) use ($userId) {
            $q->where('user_notification.user_id', $userId);
        })
            ->with(['users' => function ($q) use ($userId) {
                $q->where('user_notification.user_id', $userId);
            }])
            ->where('id', $id)
            ->first();

        if (!$notification) {
            abort(404);
        }

        return CmsResponse::success(
            data: (new NotificationResource($notification))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    /**
     * Mark a single notification as read (Highly Recommended to add)
     */
    public function read(string $id)
    {

        $updatedRows = $this->repo->read($id, Auth::id());
        if ($updatedRows === 0) {
            return CmsResponse::error(
                message: __('Notification not found in this user\'s inbox.'),
            );
        }

        return CmsResponse::success(
            message: __('messages.updated_successfully'),
        );
    }

    /**
     * Mark all notifications as read for the authenticated user
     */
    public function readAll(Request $request)
    {

        $updatedRows = $this->repo->readAll(Auth::id());

        return CmsResponse::success(
            message: __('messages.updated_successfully') . " ({$updatedRows} read)",
        );
    }

    /**
     * Delete a notification
     */
    public function destroy(Request $request, Notification $notification)
    {
        $notification = Notification::whereHas('users', function ($q) {
            $q->where('user_notification.user_id', Auth::id());
        })->where('id', $notification->id)->first();

        if (!$notification) {
            abort(404);
        }

        $this->repo->deleteForUser($notification, Auth::id());

        return CmsResponse::success(
            message: __('messages.deleted_successfully', ['count' => 1]),
        );
    }
}
