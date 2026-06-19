<?php

namespace App\Http\Requests\PromotionRule;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\PromotionRule\PromotionRuleValidationRules;

class UpdateAllPromotionRuleRequest extends FormRequest
{
    use PromotionRuleValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->getPromotionRuleRules('update_all');
    }
}
