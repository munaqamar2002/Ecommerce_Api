<?php

namespace App\Models\Promotion;

use App\Models\GeneralModel;

class PromotionRuleTranslation extends GeneralModel
{

    protected $table = 'promotion_rule_translations';

    public $timestamps = false;

    protected $guarded = ['id'];
}
