<?php

namespace App\Repositories\Eloquent;

use App\Enums\OrderStatusEnum;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderRepository implements OrderRepositoryInterface
{
    public function __construct(private readonly Order $model) {}

    /**
     * إنشاء طلب جديد مع تطبيق العروض الترويجية تلقائياً
     */
    // public function store(array $data): Model
    // {
    //     return DB::transaction(function () use ($data) {
    //         // 1. حساب المجموع الفرعي (Subtotal) من المنتجات لضمان دقة السعر
    //         // $subtotal = collect($data['items'])->sum(function ($item) {
    //         //     return $item['price'] * $item['quantity'];
    //         // });

    //         // 2. تحديد كلفة الشحن المبدئية (مثلاً من البيانات المرسلة أو من قاعدة بيانات الشركات)
    //         // $originalShippingFee = (float) ($data['delivery_fee'] ?? 0);

    //         // 3. استدعاء الخدمة لحساب الخصومات المتاحة (منتجات + شحن)
    //         // $discountData = \App\Services\OrderService::calculateDiscounts($data['items'], $originalShippingFee);

    //         // 4. إنشاء رأس الطلب (Order Header) بالقيم المحسوبة نهائياً
    //         /** @var Order $order */
    //         $order = $this->model->create([
    //             'user_id'               => $data['user_id'],
    //             'shipping_company_id' => $data['shipping_company_id'] ?? null,
    //             'address'               => $data['address'],
    //             'payment_method'        => $data['payment_method'],
    //             'delivery_method'       => $data['delivery_method'],
    //             'status'                => \App\Enums\OrderStatusEnum::PENDING->value,

    //             // القيم المالية المحسوبة
    //             // 'subtotal'              => $subtotal,
    //             // 'delivery_fee'          => $discountData['final_shipping_cost'],
    //             // 'discount_amount'       => $discountData['total_discount'],
    //             // 'total_amount' => ($subtotal + $discountData['final_shipping_cost']) - $discountData['product_discount'],
    //         ]);

    //         // 5. حفظ أصناف الطلب (Order Items)
    //         foreach ($data['items'] as $item) {
    //             $order->items()->create([
    //                 'item_id'  => $item['item_id'],
    //                 'quantity' => $item['quantity'],
    //                 'price'    => $item['price'],
    //             ]);
    //         }

    //         foreach ($discountData['applied_rules'] as $applied) {
    //             $order->promotionUsages()->create([
    //                 'promotion_rule_id' => $applied['rule']->id,
    //                 'user_id'           => $data['user_id'],
    //                 'discount_amount'   => $applied['amount'],
    //                 'used_at'           => now(),
    //             ]);
    //         }

    //         return $this->show($order);
    //     });
    // }

    public function store(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $shippingCost = 0;

            // 1. توحيد جلب معرف المستخدم (من الـ Auth أو من البيانات الممررة)
            $userId = $data['user_id'];
            $user =  \App\Models\User::find($data['user_id'] ?? null);
            $userPriceCategoryId = $user?->price_category_id;

            if (!$userId) {
                abort(400, 'User ID is required to create an order.');
            }

            // 2. جلب المنتجات وأسعارها وتجهيزها
            $itemIds = collect($data['items'])->pluck('item_id')->toArray();
            $dbItems = \App\Models\Item\Item::with(['tieredPrices' => function ($q) use ($userPriceCategoryId) {
                if ($userPriceCategoryId) {
                    $q->where('price_category_id', $userPriceCategoryId);
                }
            }])->whereIn('id', $itemIds)->get()->keyBy('id');

            $resolvedItems = [];
            $initialSubtotal = 0; // متغير لحساب السعر الإجمالي قبل الخصم

            foreach ($data['items'] as $reqItem) {
                $dbItem = $dbItems->get($reqItem['item_id']);
                if (!$dbItem) continue;

                // الحصول على السعر الآمن للمستخدم
                $finalPrice = $dbItem->getActivePriceForUser($user);

                $resolvedItems[] = [
                    'item_id'  => $reqItem['item_id'],
                    'quantity' => $reqItem['quantity'],
                    'price'    => $finalPrice,
                ];

                // حساب السعر الإجمالي المبدئي للمنتجات
                $initialSubtotal += ($finalPrice * $reqItem['quantity']);
            }

            $data['items'] = $resolvedItems;

            // تحديد رسوم الشحن الأساسية (يمكنك تعديلها لجلبها من جدول شركات الشحن لاحقاً)
            $initialShippingCost = $data['delivery_fee'] ?? 0;

            // 2. حساب الخصومات
            $discountResult = \App\Services\OrderService::calculateDiscounts(
                items: $data['items'],
                shippingCost: $initialShippingCost,
                userId: $userId
            );

            // 4. استخراج الـ IDs الخاصة بالعروض الترويجية التي تم تطبيقها
            $subtotalPromotionId = null;
            $shippingPromotionId = null;

            if (!empty($discountResult['applied_rules'])) {
                foreach ($discountResult['applied_rules'] as $appliedRule) {
                    $rule = $appliedRule['rule'];

                    // فحص نوع العرض هل هو للمنتجات أم للشحن
                    if ($rule->benefit_target === \App\Enums\PromotionBenefitTargetEnum::SUBTOTAL->value) {
                        $subtotalPromotionId = $rule->id;
                    } elseif ($rule->benefit_target === \App\Enums\PromotionBenefitTargetEnum::SHIPPING->value) {
                        $shippingPromotionId = $rule->id;
                    }
                }
            }

            // 5. تجهيز بيانات الطلب الأساسية للحفظ
            $orderData = collect($data)->only([
                'shipping_company_id',
                'address',
                'payment_method',
                'delivery_method',
            ])->toArray();

            $orderData['user_id'] = $userId;
            $orderData['status']  = \App\Enums\OrderStatusEnum::PENDING->value;

            // تخزين الأسعار قبل وبعد الخصم والـ Foreign Keys للعروض
            $orderData['delivery_fee']                = $initialShippingCost;
            $orderData['delivery_fee_after_discount'] = $discountResult['final_shipping_cost'];
            $orderData['sub_total_after_discount']    = max(0, $initialSubtotal - $discountResult['product_discount']);
            $orderData['subtotal_promotion_id']       = $subtotalPromotionId;
            $orderData['shipping_promotion_id']       = $shippingPromotionId;

            // 6. إنشاء الطلب في قاعدة البيانات
            $order = $this->model->create($orderData);

            // 7. إضافة المنتجات إلى الطلب
            $orderItems = [];
            $now = now();
            foreach ($data['items'] as $item) {
                $orderItems[] = [
                    'order_id'   => $order->id,
                    'item_id'    => $item['item_id'],
                    'price'      => $item['price'],
                    'quantity'   => $item['quantity'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            \App\Models\OrderItem::insert($orderItems);

            // 8. تسجيل الاستخدام في جدول PromotionRuleUsage (حتى لا يتجاوز المستخدم الحد المسموح للاستخدام)
            if (!empty($discountResult['applied_rules'])) {
                foreach ($discountResult['applied_rules'] as $appliedRule) {
                    \App\Models\Promotion\PromotionRuleUsage::create([
                        'promotion_rule_id' => $appliedRule['rule']->id,
                        'user_id'           => $userId,
                        'order_id'          => $order->id,
                        'discount_amount'   => $appliedRule['amount'],
                    ]);
                }
            }

            return $this->show($order);
        });
    }


    public function update(Model $order, array $data, $user = null): Model
    {
        return DB::transaction(function () use ($order, $data, $user) {
            /** @var Order $order */
            $order->update($this->extractOrderData($data, $order, $user));

            return $this->show($order->fresh());
        });
    }


    public function show(Model $model): Model
    {
        return $model->load([
            'user',
            'items.item.translations',
            'shippingCompany.translations',
        ]);
    }

    public function changeStatus(Order $order, string $newStatus, $user, ?string $reason = null): Order
    {
        $isAdmin = $user->type === 'admin';

        // 1. ADMIN BYPASS: If admin, ignore all rules and update status directly
        if ($isAdmin) {
            $order->update([
                'status'      => $newStatus,
                'reason'      => $reason,
                // Automatically set is_accepted based on the status chosen
                // 'is_accepted' => in_array($newStatus, [
                //     OrderStatusEnum::PREPARING->value,
                //     OrderStatusEnum::DELIVERING->value,
                //     OrderStatusEnum::COMPLETED->value
                // ]),
            ]);

            return $order->fresh();
        }
        //If not admin, they must pass through the switch logic
        // Security check: order must belong to user
        if ($order->user_id !== $user->id) {
            abort(403, 'You are not authorized to update this order.');
        }
        switch ($newStatus) {

            case OrderStatusEnum::PREPARING->value: // Previously "Accept"
                if (!$isAdmin) abort(403, 'Only admins can accept orders.');
                if (in_array($order->status, [OrderStatusEnum::CANCELLED, OrderStatusEnum::REJECTED])) {
                    abort(400, "Cannot accept an order that has already been cancelled or rejected.");
                }
                $order->update([
                    'status' => OrderStatusEnum::PREPARING,
                    'is_accepted' => true,
                    'reason' => null,
                ]);
                break;

            case OrderStatusEnum::REJECTED->value:
                if (!$isAdmin) abort(403, 'Only admins can reject orders.');
                $order->update([
                    'status' => OrderStatusEnum::REJECTED,
                    'is_accepted' => false,
                    'reason' => $reason,
                ]);
                break;

            case OrderStatusEnum::CANCELLED->value:
                if (!$isAdmin) {
                    // User specific cancel rules
                    if ($order->status !== OrderStatusEnum::PROCESSING) {
                        abort(400, 'You can only cancel your order when it is processing.');
                    }
                    if ($order->is_accepted === true) {
                        abort(400, 'You cannot cancel this order because it has already been accepted and is preparing.');
                    }
                }
                $order->update([
                    'status' => OrderStatusEnum::CANCELLED,
                    'is_accepted' => false,
                    'reason' => $reason,
                ]);
                break;

            case OrderStatusEnum::DELIVERING->value:
                if (!$isAdmin) abort(403, 'Only admins can mark orders as delivering.');
                if ($order->status !== OrderStatusEnum::PREPARING) {
                    abort(400, 'Order must be in preparing status to start delivering.');
                }
                $order->update(['status' => OrderStatusEnum::DELIVERING]);
                break;

            case OrderStatusEnum::COMPLETED->value:
                if (!$isAdmin) abort(403, 'Only admins can mark orders as completed.');
                if ($order->status !== OrderStatusEnum::DELIVERING) {
                    abort(400, 'Order must be in delivering status to be completed.');
                }
                $order->update(['status' => OrderStatusEnum::COMPLETED]);
                break;

            default:
                abort(400, "Invalid status transition.");
        }
        return $order->fresh();
    }

    public function deleteOrder(Order $order, $user): bool
    {
        $isAdmin = $user->type === 'admin';

        if (!$isAdmin) {
            if ($order->user_id !== $user->id) {
                abort(403, 'You are not authorized to delete this order.');
            }
            if ($order->status !== OrderStatusEnum::PENDING) {
                abort(400, 'You can only delete your order while it is in the pending state.');
            }
        }

        return $order->delete();
    }

    public function delete(Model $model): bool
    {
        return $model->delete();
    }

    public function destroy(Model $model): bool
    {
        return $model->delete();
    }

    protected function extractOrderData(array $data, ?Order $existing = null): array
    {
        $orderData = collect($data)->only([
            'user_id',
            'shipping_company_id',
            'address',
            'delivery_fee',
            'payment_method',
            'delivery_method',
            'is_accepted',
            'reference_number'
        ])->toArray();

        if (isset($data['status'])) {
            $orderData['status'] = $data['status'];
        } elseif (!$existing) {
            $orderData['status'] = OrderStatusEnum::PENDING;
        }

        if (isset($data['is_accepted'])) {
            $orderData['is_accepted'] = (bool) $data['is_accepted'];
        }

        return $orderData;
    }
}
