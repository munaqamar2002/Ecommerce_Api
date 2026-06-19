<?php

namespace App\Http\Controllers;

use App\Enums\{DeliveryMethodEnum, NotificationTypeEnum, OrderStatusEnum, ResourceTypeEnum};
use App\Http\Requests\Order\{ChangeOrderStatusRequest, StoreOrderRequest, UpdateOrderRequest};
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use App\Services\AppNotificationService;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderRepositoryInterface $repo
    ) {}

    /**
     * Display a listing of the orders.
     */
    public function index(Request $request)
    {
        $currentUser = $request->user();
        $currentUserIsAdmin = $request->isDashboardAndAdmin();

        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: resolve(Order::class),
            customFilterHandlers: [],
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($currentUser, $currentUserIsAdmin) {
                if (!$currentUserIsAdmin && $currentUser) {
                    $query->where('user_id', $currentUser->id);
                }
                $relationships = ItemController::loadRelationships('items.item.', $currentUser, $currentUserIsAdmin);
                $query->with([
                    'user',
                    // 'items.item.translations',
                    'shippingCompany.translations',
                ]);
                $query->with($relationships);
            },
        );

        $result['data'] = collect($result['data'])->map(function ($order) {
            return (new OrderResource($order))->withFields(request()->get('fields'))->toArray(request());
        })->all();

        return CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination'],
        );
    }

    /**
     * Store a newly created order in storage.
     */
    public function store(StoreOrderRequest $request, AppNotificationService $notifier)
    {

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;
        $order = $this->repo->store($data);

        $notifier->sendToChannel(
            channelName: 'admins',
            title: 'طلب جديد 🚨',
            body: 'تم استلام طلب جديد #' . $order->order_code . ' من قبل ' . $request->user()->first_name,
            type: NotificationTypeEnum::ORDER->value,
            extraData: [
                'order_id'      => $order->id,
            ],
            resourceId: $order->id,
            resourceType: NotificationTypeEnum::ORDER->value
        );

        return CmsResponse::success(
            message: __('cms.messages.added_successfully'),
            data: (new OrderResource($order))->withFields(request()->get('fields'))->toArray(request()),
        );
    }

    /**
     * Display the specified order.
     */
    public function show(Request $request, Order $order)
    {
        $order = $this->repo->show($order);

        $currentUser = $request->user();
        $currentUserIsAdmin = $request->isDashboardAndAdmin();
        $relationships = ItemController::loadRelationships('items.item.', $currentUser, $currentUserIsAdmin);
        $order->load($relationships);
        return CmsResponse::success(
            data: (new OrderResource($order))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    public function changeStatus(ChangeOrderStatusRequest $request, Order $order, AppNotificationService $notifier)
    {
        $newStatus = $request->validated('status');
        $reason = $request->validated('reason');
        $user = $request->user();
        $isAdmin = $user->type === 'admin';

        $order = $this->repo->changeStatus(
            $order,
            $newStatus,
            $user,
            $reason
        );

        Log::info('--- DEBUGGING NOTIFICATION ---');
        Log::info('Order User ID is: ' . $order->user_id);

        $tokens = \App\Models\FcmToken::where('user_id', $order->user_id)->get();
        Log::info('Number of FCM Tokens found for this user: ' . $tokens->count());
        Log::info('The new Status: ' . $newStatus);

        $title = "تحديث حالة الطلب 📦";
        $body  = "حالة طلبك #{$order->order_code} هي: قيد الانتظار .";
        $notifyTarget = 'user'; // By default, we notify the customer

        switch ($newStatus) {
            case OrderStatusEnum::PREPARING->value:
                $title = "تم قبول الطلب 🍳";
                $body  = "تم قبول طلبك #{$order->order_code} وجاري تحضيره.";
                break;

            case OrderStatusEnum::DELIVERING->value:
                $title = "طلبك قيد التوصيل 🚚";
                $body  = "طلبك #{$order->order_code} قيد التوصيل.";
                break;

            case OrderStatusEnum::COMPLETED->value:
                $title = "تم استلام الطلب 🎉";
                $body  = "تم استلام طلبك #{$order->order_code} بنجاح.";
                break;

            case OrderStatusEnum::REJECTED->value:
                $title = "تم رفض الطلب ❌";
                $body  = "تم رفض طلبك #{$order->order_code}." . ($reason ? " السبب: {$reason}" : "");
                break;

            case OrderStatusEnum::CANCELLED->value:
                $notifyTarget = 'admins';
                $title = "تم إلغاء الطلب ⚠️";
                $body  = "العميل {$user->name} قام بإلغاء طلبه #{$order->order_code}.";
                break;
        }

        // 3. Send the Push Notification safely
        try {
            $extraData = [
                'order_id' => $order->id,
                'status'   => $order->status->value,
            ];

            if ($notifyTarget == 'user') {
                $notifier->sendToChannel(
                    channelName: 'user.' . $order->user_id,
                    title: $title,
                    body: $body,
                    type: NotificationTypeEnum::CHANGE_STATUS->value,
                    extraData: $extraData,
                    resourceId: $order->id,
                    resourceType: ResourceTypeEnum::ORDER->value
                );
            } elseif ($notifyTarget === 'admins') {
                $notifier->sendToChannel(
                    channelName: 'admins',
                    title: $title,
                    body: $body,
                    type: NotificationTypeEnum::CHANGE_STATUS->value,
                    extraData: $extraData,
                    resourceId: $order->id,
                    resourceType: ResourceTypeEnum::ORDER->value

                );
            }
        } catch (\Exception $e) {
            // Log the error but don't fail the order status update!
            Log::error("Failed to send order status notification: " . $e->getMessage());
        }

        return CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            // data: (new OrderResource($order))->withFields(request()->get('fields'))->toArray(request())
            data: [
                'item_id' => $order->id,
                'status'  => $order->status,
            ]
        );
    }

    public function destroy(Request $request, Order $order)
    {
        $this->repo->deleteOrder($order, $request->user());

        return CmsResponse::success(
            message: __('cms.messages.deleted_successfully'),
        );
    }

    /**
     * Update the specified order in storage.
     */
    public function update(UpdateOrderRequest $request, Order $order, AppNotificationService $notifier)
    {
        $data = $request->validated();
        $currentUser = $request->user();
        $currentUserIsAdmin = $request->isDashboardAndAdmin();

        if (isset($data['is_accepted'])) {
            // Convert to a strict boolean just in case the API receives "1" or "true" as a string
            $isAcceptedReq = filter_var($data['is_accepted'], FILTER_VALIDATE_BOOLEAN);

            if ($isAcceptedReq === true) {
                // 1. Only the client can set is_accepted to true
                if ($currentUserIsAdmin) {
                    abort(403, 'Only the client can manually accept the order.');
                }

                // 2. The client can only accept the order if it is in the PROCESSING status
                if ($order->status->value !== OrderStatusEnum::PROCESSING->value) {
                    $data['is_accepted'] = false;
                }
            }
        }
        $isByHand = $order->delivery_method == DeliveryMethodEnum::BY_HAND->value;

        // Only admins can modify delivery_fee, and only if it's not by hand
        if ($isByHand || !$currentUserIsAdmin) {
            unset($data['delivery_fee']);
        }

        // 1. Capture the old status
        $oldIsAccepted = $order->is_accepted;
        $oldReferenceNumber = $order->reference_number;

        $updatedOrder = $this->repo->update($order, $data);

        $userName = $currentUser->first_name ?? 'العميل';
        //2. Check if the value successfully changed and user is NOT admin 
        if (!$currentUserIsAdmin && (bool)$updatedOrder->is_accepted !== (bool)$oldIsAccepted) {
            try {
                // Determine if they accepted or rejected it for a clearer message
                $actionText = $updatedOrder->is_accepted ? 'بالموافقة على' : 'برفض';


                $notifier->sendToChannel(
                    channelName: 'admins',
                    title: 'تحديث من العميل 👤',
                    body: "قام {$userName} {$actionText} الطلب #{$updatedOrder->order_code}.",
                    type: NotificationTypeEnum::ORDER->value,
                    extraData: [
                        'order_id'    => $updatedOrder->id,
                        'is_accepted' => $updatedOrder->is_accepted,
                    ],
                    resourceId: $updatedOrder->id,
                    resourceType: ResourceTypeEnum::ORDER->value
                );
            } catch (\Exception $e) {
                Log::error("Failed to send is_accepted notification to admins: " . $e->getMessage());
            }
        }

        // --- 3. NOTIFICATION LOGIC: reference_number entered ---
        if (!$currentUserIsAdmin && !empty($updatedOrder->reference_number) && $updatedOrder->reference_number !== $oldReferenceNumber) {
            try {
                $notifier->sendToChannel(
                    channelName: 'admins',
                    title: 'تأكيد الدفع (شام كاش) 💸',
                    body: "قام {$userName} بإدخال رقم الحوالة ({$updatedOrder->reference_number}) للطلب #{$updatedOrder->order_code}.",
                    type: NotificationTypeEnum::ORDER->value,
                    extraData: [
                        'order_id'         => $updatedOrder->id,
                        'reference_number' => $updatedOrder->reference_number,
                    ],
                    resourceId: $updatedOrder->id,
                    resourceType: ResourceTypeEnum::ORDER->value
                );
            } catch (\Exception $e) {
                Log::error("Failed to send reference_number notification to admins: " . $e->getMessage());
            }
        }
        return CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: (new OrderResource($updatedOrder))->withFields(request()->get('fields'))->toArray($request)
        );
    }
}
