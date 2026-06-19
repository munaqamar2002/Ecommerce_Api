<?php

namespace App\Models\Promotion;

use App\Models\GeneralModel;
use HMsoft\Cms\Traits\General\IsAutoFilterable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionRuleScope extends GeneralModel
{
    use IsAutoFilterable;

    protected $table = 'promotion_rule_scopes';

    protected $guarded = ['id'];

    public $timestamps = false; // هذا الجدول لا يحتاج توقيت

    protected function getRelationshipsExtra(): array
    {
        return [
            'promotionRule' => 'promotionRule',
        ];
    }

    public function promotionRule(): BelongsTo
    {
        return $this->belongsTo(PromotionRule::class);
    }
}
