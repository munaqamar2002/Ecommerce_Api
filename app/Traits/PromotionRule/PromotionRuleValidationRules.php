<?php

namespace App\Traits\PromotionRule;

use App\Enums\PromotionApplyToEnum;
use App\Enums\PromotionBenefitTargetEnum;
use App\Enums\PromotionBenefitTypeEnum;
use App\Enums\PromotionScopeTypeEnum;
use Illuminate\Validation\Rule;

trait PromotionRuleValidationRules
{
    /**
     * الحصول على قواعد التحقق بناءً على نوع العملية
     *
     * @param string $action 'create', 'update', or 'update_all'
     * @return array
     */
    protected function getPromotionRuleRules(string $action = 'create'): array
    {
        return match ($action) {
            'update'     => $this->getUpdateRules(),
            'update_all' => $this->getUpdateAllRules(),
            'store', 'create' => $this->getStoreRules(), // توافق مع التسميتين
            default      => [],
        };
    }

    /**
     * القواعد المشتركة الأساسية
     */
    private function baseRules(): array
    {
        return [
            'min_spend'             => ['numeric', 'min:0'],
            'min_item_count'        => ['nullable', 'integer', 'min:0'],
            'benefit_target'        => [Rule::in(PromotionBenefitTargetEnum::values())],
            'benefit_value'         => ['numeric', 'min:0'],
            'max_discount_amount'   => ['nullable', 'numeric', 'min:0'],
            'apply_to'              => ['in:entire_order,specific_items'],
            'usage_limit_total'     => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_user'  => ['nullable', 'integer', 'min:1'],
            'priority'              => ['integer'],
            'is_stackable'          => ['boolean'],
            'is_active'             => ['boolean'],
            'start_date'            => ['nullable', 'date'],
            'end_date'              => ['nullable', 'date', 'after_or_equal:start_date'],

            // قواعد النطاقات (Scopes)
            'scopes'                => ['nullable', 'array'],
            'scopes.*.scope_type'   => ['required_with:scopes', Rule::in(PromotionScopeTypeEnum::values())],
            'scopes.*.scope_id'     => ['required_with:scopes', 'integer'],
            'scopes.*.is_exclusion' => ['boolean'],

            // قواعد الترجمة (Locales)
            'locales.*.locale'      => ['required', 'string'],
            'locales.*.title'       => ['nullable', 'string', 'max:255'],
            'locales.*.description' => ['nullable', 'string'],
        ];
    }

    private function getStoreRules(): array
    {
        return array_merge($this->baseRules(), [
            'benefit_target' => ['required', Rule::in(PromotionBenefitTargetEnum::values())],
            'benefit_type'   => ['required', Rule::in(PromotionBenefitTypeEnum::values())],
            'benefit_value'  => ['required', 'numeric', 'min:0'],
            'locales'        => ['required', 'array', 'min:1'],
            'apply_to'              => [Rule::in(PromotionApplyToEnum::values())],
        ]);
    }

    private function getUpdateRules(): array
    {
        $rules = [];
        foreach ($this->baseRules() as $key => $rule) {
            $rules[$key] = array_merge(['sometimes'], (array)$rule);
        }

        $rules['benefit_target'] = ['sometimes', 'in:subtotal,shipping'];
        $rules['benefit_type']   = ['sometimes', 'in:fixed,percentage'];
        $rules['locales']        = ['sometimes', 'array', 'min:1'];

        return $rules;
    }

    private function getUpdateAllRules(): array
    {
        $singleUpdateRules = $this->getUpdateRules();

        $rules = [
            '*'    => ['required', 'array', 'min:1'],
            '*.id' => ['required', 'integer', 'exists:promotion_rules,id'],
        ];

        foreach ($singleUpdateRules as $field => $fieldRules) {
            $rules["*.{$field}"] = $fieldRules;
        }

        return $rules;
    }
}
