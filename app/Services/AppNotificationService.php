<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\FcmToken;
use App\Data\NotificationData;
use Illuminate\Support\Facades\Log;
use App\Enums\ResourceTypeEnum;

class AppNotificationService
{
    public function __construct(protected FirebaseNotificationService $firebaseService) {}

    public function sendBroadcast(string $title, string $body, string $type, array $extraData = [], ?int $resourceId = null, ?string $resourceType = null)
    {
        // 1. Save to Database
        $notification = Notification::create([
            'title'         => $title,
            'body'          => $body,
            'type'          => $type,
            'extra_data'    => $extraData,
            'resource_id'   => $resourceId,
            'resource_type' => $resourceType
        ]);

        // 2. Get distinct user_ids for everyone EXCEPT admins based on the topic_name column!
        // We select distinct user_id so we don't attach the same notification to the same user twice if they have multiple devices.
        FcmToken::where('topic_name', '!=', 'admins')
            ->whereNotNull('user_id')
            ->select('user_id')
            ->distinct()
            ->chunk(1000, function ($tokens) use ($notification) {
                $pivotData = [];
                foreach ($tokens as $token) {
                    $pivotData[$token->user_id] = ['is_read' => false];
                }
                $notification->users()->syncWithoutDetaching($pivotData);
            });

        // 3. Send to Firebase Global Topic
        try {
            $info = new NotificationData(
                'topic',
                'broadcast',
                array_merge(['title' => $title, 'body' => $body, 'type' => $type, 'resource_id' => $resourceId, 'resource_type' => $resourceType], $extraData),
            );
            $this->firebaseService->send($info);
        } catch (\Exception $e) {
            Log::error("Firebase Broadcast Failed: " . $e->getMessage());
        }

        return $notification;
    }

    public function sendToChannel(string $channelName, string $title, string $body, string $type, array $extraData = [], ?int $resourceId = null, ?string $resourceType = null)
    {
        // 1. Save to Database
        $notification = Notification::create([
            'title'         => $title,
            'body'          => $body,
            'type'          => $type,
            'extra_data'    => $extraData,
            'resource_id'   => $resourceId,
            'resource_type' => $resourceType
        ]);

        // 2. Get distinct user_ids subscribed to this specific channel
        $userIds = FcmToken::where('topic_name', $channelName)
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id');

        if ($userIds->isEmpty()) return $notification;

        // 3. Attach to User Pivot Table
        $pivotData = [];
        foreach ($userIds as $userId) {
            $pivotData[$userId] = ['is_read' => false];
        }
        $notification->users()->syncWithoutDetaching($pivotData);

        // 4. Send to Firebase Channel Topic
        try {
            $info = new NotificationData(
                'topic',
                $channelName,
                array_merge(['title' => $title, 'body' => $body, 'type' => $type, 'resource_id' => $resourceId, 'resource_type' => $resourceType], $extraData),
            );
            $this->firebaseService->send($info);
        } catch (\Exception $e) {
            Log::error("Firebase Topic Send Failed: " . $e->getMessage());
        }

        return $notification;
    }
}
