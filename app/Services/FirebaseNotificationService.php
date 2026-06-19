<?php

namespace App\Services;

use App\Data\NotificationData;
use App\Models\FcmToken;
use App\Models\User;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class FirebaseNotificationService
{
    public function __construct(protected Messaging $messaging) {}

    public function subscribeToTopicHandler(string $topicName, string $fcmToken): array
    {
        try {
            return $this->messaging->subscribeToTopic($topicName, $fcmToken);
        } catch (Throwable $th) {
            Log::error('CRITICAL: Firebase subscribeToTopic failed.', [
                'topic' => $topicName,
                'error_message' => $th->getMessage(),
            ]);
            throw $th;
        }
    }

    public function unsubscribeFromTopicHandler(string $topicName, string $fcmToken): array
    {
        try {
            return $this->messaging->unsubscribeFromTopic($topicName, $fcmToken);
        } catch (Throwable $th) {
            Log::warning('Firebase unsubscribeFromTopic failed.', ['topic' => $topicName, 'error' => $th->getMessage()]);
            throw $th;
        }
    }

    public function cleanupStaleTokensForUser(User $user, string $currentToken): void
    {
        // Get all OTHER tokens for this user using the correct column name 'fcm_token'
        $otherTokens = FcmToken::where('user_id', $user->id)
            ->where('fcm_token', '!=', $currentToken)
            ->pluck('fcm_token')
            ->toArray();

        if (empty($otherTokens)) {
            return;
        }

        try {
            $validationResult = $this->messaging->validateRegistrationTokens($otherTokens);

            $tokensToDelete = array_merge(
                $validationResult['invalid'],
                $validationResult['unknown']
            );

            if (!empty($tokensToDelete)) {
                Log::info('Login cleanup: Found ' . count($tokensToDelete) . ' stale tokens for user ' . $user->id);
                FcmToken::whereIn('fcm_token', $tokensToDelete)->delete();
            }
        } catch (Throwable $e) {
            Log::error('Error during FCM token cleanup for user ' . $user->id . ': ' . $e->getMessage());
        }
    }

    public function send(NotificationData $info)
    {
        try {
            $message = CloudMessage::withTarget($info->targetType, $info->targetValue);

            // if (isset($info->data['title']) && isset($info->data['body'])) {
            //     $notification = Notification::create(
            //         $info->data['title'],
            //         $info->data['body']
            //     );
            //     //$message = $message->withNotification($notification);
            // }

            if (!empty($info->data)) {
                $message = $message->withData($info->data);
            }

            return $this->messaging->send($message);
        } catch (Throwable $th) {
            Log::error('Failed to send FCM message.', ['target' => $info->targetValue, 'error' => $th->getMessage()]);
            throw $th;
        }
    }

    /**
     * Send a message to multiple tokens (devices) at once.
     *
     * @return \Kreait\Firebase\Messaging\MulticastSendReport|null
     */
    public function sendMulticast(NotificationData $info, array $tokens)
    {
        if (empty($tokens)) {
            return null;
        }

        try {
            // 1. Build the Message
            $message = CloudMessage::new();

            if (isset($info->data['title']) && isset($info->data['body'])) {
                $notification = Notification::create(
                    $info->data['title'],
                    $info->data['body']
                );
                $message = $message->withNotification($notification);
            }

            if (!empty($info->data)) {
                $message = $message->withData($info->data);
            }

            // 2. Send via Multicast
            $report = $this->messaging->sendMulticast($message, $tokens);

            // 3. Auto-Cleanup: Delete tokens that Firebase says are invalid/unregistered
            $invalidTokens = $report->invalidTokens();
            if (!empty($invalidTokens)) {
                Log::info('Deleting ' . count($invalidTokens) . ' invalid tokens after multicast.');
                FcmToken::whereIn('fcm_token', $invalidTokens)->delete();
            }

            return $report;
        } catch (Throwable $th) {
            Log::error('Failed to send Multicast FCM message.', ['error' => $th->getMessage()]);
            throw $th;
        }
    }
}
