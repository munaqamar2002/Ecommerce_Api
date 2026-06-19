<?php

namespace App\Models;

use App\Enums\{OrderStatusEnum, PaymentMethodEnum, DeliveryMethodEnum};
use App\Models\Promotion\PromotionRule;
use App\Models\Promotion\PromotionRuleUsage;
use App\Models\User;
use App\Models\ShippingCompany\ShippingCompany;
use HMsoft\Cms\Models\GeneralModel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends GeneralModel
{
    use HasFactory;

    protected $table = 'orders';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'address' => 'array',
            'delivery_fee' => 'float',
            'is_accepted' => 'boolean',
            'delivery_fee_after_discount' => 'float',
            'sub_total_after_discount' => 'float',
            'status' => OrderStatusEnum::class,
            'payment_method' => PaymentMethodEnum::class,
            'delivery_method' => DeliveryMethodEnum::class,

        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shippingCompany(): BelongsTo
    {
        return $this->belongsTo(ShippingCompany::class, 'shipping_company_id');
    }

    public function defineRelationships(): array
    {
        return [
            'user' => 'user',
            'shippingCompany' => 'shippingCompany',
            'items' => 'items',
            'subtotalPromotion' => 'subtotalPromotion',
            'shippingPromotion' => 'shippingPromotion',
        ];
    }

    public function promotionUsages(): HasMany
    {
        return $this->hasMany(PromotionRuleUsage::class);
    }

    public function subtotalPromotion(): BelongsTo
    {
        return $this->belongsTo(PromotionRule::class, 'subtotal_promotion_id');
    }

    public function shippingPromotion(): BelongsTo
    {
        return $this->belongsTo(PromotionRule::class, 'shipping_promotion_id');
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            // Generate order code if missing
            if (empty($order->order_code)) {
                //$order->order_code = '#' . str_pad(random_int(10000, 99999), 5, '0', STR_PAD_LEFT);
                // $order->order_code = '#' . strtoupper(bin2hex(random_bytes(4)));
                $order->order_code = '#' . strtoupper(Str::random(6));
            }

            if (is_null($order->status)) {
                $order->status = OrderStatusEnum::PENDING;
            }
            if (is_null($order->is_accepted)) {
                $order->is_accepted = false;
            }
        });
    }
}
