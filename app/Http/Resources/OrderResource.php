<?php

namespace App\Http\Resources;

use HMsoft\Cms\Facades\CmsConfig;
use HMsoft\Cms\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

class OrderResource extends BaseJsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function resolveData(Request $request): array
    {
        return [
            //Header:
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', function () use ($request) {
                return (new UserResource($this->user))->toArray($request);
            }),

            'shipping_company' => $this->whenLoaded('shippingCompany', function () use ($request) {
                return (new ShippingCompanyResource($this->shippingCompany))->toArray($request);
            }),
            'address' => $this->address,
            'delivery_fee' => $this->delivery_fee,
            'delivery_fee_after_discount' => $this->delivery_fee_after_discount,

            'sub_total_after_discount' => $this->sub_total_after_discount,
            'order_code' => $this->order_code,
            'reference_number' => $this->reference_number,
            'is_accepted' => $this->is_accepted,
            'status' => $this->status?->value,
            'payment_method' => $this->payment_method?->value,
            'delivery_method' => $this->delivery_method?->value,
            'reason' => $this->reason,

            'sham_cach_code' => CmsConfig::getWebConfig('sham_cach_code'),
            'sham_cach_qr'   => CmsConfig::getWebConfig('sham_cach_qr_url'),

            // عرض تفاصيل الـ Promotions إذا تم تحميلها
            'subtotal_promotion' => $this->whenLoaded('subtotalPromotion', function () {
                // بافتراض أن لديك PromotionRuleResource، يمكنك استخدامه هنا
                // return new PromotionRuleResource($this->subtotalPromotion);
                return $this->subtotalPromotion;
            }),

            'shipping_promotion' => $this->whenLoaded('shippingPromotion', function () {
                return $this->shippingPromotion;
            }),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'items' => $this->whenLoaded('items', function () use ($request) {
                return $this->items->map(function ($orderItem) use ($request) {
                    return (new OrderItemResource($orderItem))->toArray($request);
                });
            }),
        ];
    }
}
