<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\FcmToken;
use HMsoft\Cms\Facades\CmsResponse;
use App\Services\FirebaseNotificationService;
use Illuminate\Support\Facades\Log;

class FirebaseController extends Controller
{
    public function __construct(protected FirebaseNotificationService $firebaseService)
    {
    }

    public function syncSubscription(Request $request)
    {
        $request->validate([
            'topic_name' => 'nullable|string',
            'fcm_token'  => 'required|string',
        ]);

        $user = $request->user();
        $fcmToken = $request->fcm_token;
        $topicName = $request->topic_name;

        if ($topicName === 'admins') {
            // Adjust this condition based on how you handle roles in your User model
            // For example, it might be: $user->is_admin === false
            if (!$user || $user->type !== 'admin') {
                return response()->json([
                    'message' => 'You are not authorized to join the admin channel.'
                ], 403);
            }
        }

        // Find old topic using correct column 'fcm_token'
        // $tokenRecord = FcmToken::where('fcm_token', $fcmToken)->first();
        // $oldTopic = $tokenRecord?->topic_name;

        // if ($oldTopic && $oldTopic !== $newTopic) {
        //     try {
        //         $this->firebaseService->unsubscribeFromTopicHandler($oldTopic, $fcmToken);
        //     } catch (\Exception $e) {
        //         Log::warning("Could not unsubscribe token from old topic: " . $e->getMessage());
        //     }
        // }
        $tokenRecord = FcmToken::updateOrCreate(
            ['fcm_token' => $fcmToken],[
                'user_id'    => $user ? $user->id : null, // Nullable for guests
                'topic_name' => $topicName,
            ]
        );

        // 2. Automatically subscribe EVERY device to a global "broadcast" topic
        try {
            $this->firebaseService->subscribeToTopicHandler('broadcast', $fcmToken);
        } catch (\Exception $e) {
            Log::warning("Failed to subscribe to broadcast topic: " . $e->getMessage());
        }

        // 3. If a specific channel (topic_name) was requested, subscribe them to it
        if ($topicName) {
            try {
                $this->firebaseService->subscribeToTopicHandler($topicName, $fcmToken);
            } catch (\Exception $e) {
                Log::warning("Failed to subscribe to topic {$topicName}: " . $e->getMessage());
            }
        }

        // 4. Cleanup old stale tokens for this user
        if ($user) {
            $this->firebaseService->cleanupStaleTokensForUser($user, $fcmToken);
        }

        //return response()->json(['message' => 'Token saved and synced successfully.']);
        return CmsResponse::success(
                   message :  __('Token saved and synced successfully.'),
                 );
    }

    //     if ($newTopic) {
    //     try {
    //         $this->firebaseService->subscribeToTopicHandler($newTopic, $fcmToken);
    //     } catch (\Exception $e) {
    //        // return response()->json(['message' => 'Failed to subscribe to the new topic.'], 500);
    //        return CmsResponse::error(
    //         message :  __('Failed to subscribe to the new topic.'),
    //        );

    //     }
    // }

        // Save to Database
    //     FcmToken::updateOrCreate(['fcm_token' => $fcmToken],['user_id' => $user->id, 'topic_name' => $newTopic]
    //     );

    //     // Cleanup stale tokens
    //     $this->firebaseService->cleanupStaleTokensForUser($user, $fcmToken);

    //     //return response()->json(['message' => 'Subscription synced and old tokens cleaned.']);
    //     return CmsResponse::success(
    //         message :  __('Subscription synced and old tokens cleaned.'),
    //     );
    // }

    public function unsubscribeDevice(Request $request)
    {
        $request->validate([
            'fcm_token' => 'required|string',
        ]);

        $fcmToken = $request->fcm_token;
        $user = $request->user();

        $tokenRecord = FcmToken::where('fcm_token', $fcmToken)
            ->where('user_id', $user->id)
            ->first();

        if (!$tokenRecord) {
            //return response()->json(['message' => 'Device is not subscribed or already unsubscribed.']);
            return CmsResponse::error(
                message :  __('Device is not subscribed or already unsubscribed.'),
            );
        }

        try {
            $this->firebaseService->unsubscribeFromTopicHandler($tokenRecord->topic_name, $tokenRecord->fcm_token);
        } catch (\Exception $e) {
            Log::warning("Error unsubscribing token during opt-out: " . $e->getMessage());
        }

        $tokenRecord->delete();

        //return response()->json(['message' => 'Successfully unsubscribed device.']);
        return CmsResponse::success(
            message :  __('Successfully unsubscribed device.'),
        );
    }
}
