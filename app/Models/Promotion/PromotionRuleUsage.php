<?php

namespace App\Models\Promotion;

use App\Models\GeneralModel;
use App\Models\Order;
use App\Models\User;
use HMsoft\Cms\Traits\General\IsAutoFilterable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionRuleUsage extends GeneralModel
{
    use IsAutoFilterable;

    protected $table = 'promotion_rule_usages';

    protected $guarded = ['id'];

    public $timestamps = false;

    const UPDATED_AT = null; // يحتاج فقط وقت الإنشاء (used_at)

    protected function getRelationshipsExtra(): array
    {
        return [
            'user' => 'user',
            'order' => 'order',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function promotionRule(): BelongsTo
    {
        return $this->belongsTo(PromotionRule::class);
    }
}
