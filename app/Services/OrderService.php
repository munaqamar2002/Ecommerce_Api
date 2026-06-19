<?php

namespace App\Services;

use App\Enums\PromotionApplyToEnum;
use App\Enums\PromotionBenefitTargetEnum;
use App\Enums\PromotionBenefitTypeEnum;
use App\Models\Item\Item;
use App\Models\Promotion\PromotionRule;
use App\Models\Promotion\PromotionRuleUsage;

class OrderService
{
    /**
     * حساب الخصومات (المنتجات والشحن) للطلب الحالي
     */
    public static function calculateDiscounts(array $items, float $shippingCost, ?int $userId = null): array
    {
        $itemIds = collect($items)->pluck('item_id')->toArray();
        // جلب الأقسام ضروري جداً لدعم فحص الـ Scopes الخاصة بالأقسام المتعددة
        $dbItems = Item::with('categories')->whereIn('id', $itemIds)->get()->keyBy('id');

        $result = [
            'final_shipping_cost' => $shippingCost,
            'product_discount'    => 0,
            'total_discount'      => 0,
            'applied_rules'       => []
        ];

        // 1. معالجة خصم المنتجات (Subtotal)
        $subtotalRuleData = self::getBestRuleForTarget(
            target: PromotionBenefitTargetEnum::SUBTOTAL,
            items: $items,
            dbItems: $dbItems,
            userId: $userId
        );

        if ($subtotalRuleData) {
            $rule = $subtotalRuleData['rule'];
            $eligibleAmount = $subtotalRuleData['eligible_amount'];

            $discount = self::calculateRuleValue($rule, $eligibleAmount, $shippingCost);
            $result['product_discount'] = $discount;
            $result['total_discount'] += $discount;
            $result['applied_rules'][] = ['rule' => $rule, 'amount' => $discount];
        }

        // 2. معالجة خصم الشحن (Shipping)
        $shippingRuleData = self::getBestRuleForTarget(
            target: PromotionBenefitTargetEnum::SHIPPING,
            items: $items,
            dbItems: $dbItems,
            userId: $userId
        );

        if ($shippingRuleData) {
            $rule = $shippingRuleData['rule'];

            // في حالة الشحن، الخصم يطبق على تكلفة الشحن الإجمالية
            $totalSubtotal = collect($items)->sum(fn($i) => $i['price'] * $i['quantity']);
            $discount = self::calculateRuleValue($rule, $totalSubtotal, $shippingCost);

            $actualShippingDiscount = min($discount, $shippingCost);
            $result['final_shipping_cost'] = $shippingCost - $actualShippingDiscount;
            $result['total_discount'] += $actualShippingDiscount;
            $result['applied_rules'][] = ['rule' => $rule, 'amount' => $actualShippingDiscount];
        }

        return $result;
    }

    /**
     * تجلب أفضل عرض متاح، وتقوم بفلترة العروض التي لا تحقق النصاب المطلوب من "المنتجات المشمولة" وحدود الاستخدام
     */
    private static function getBestRuleForTarget(PromotionBenefitTargetEnum $target, array $items, $dbItems, ?int $userId)
    {
        // 1. جلب جميع العروض النشطة المتاحة لهذا الهدف
        $rules = PromotionRule::with('scopes')->where('is_active', true)
            ->where('benefit_target', $target->value)
            ->where(fn($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', now()))
            ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', now()))
            ->orderBy('priority', 'desc') // الترتيب بالأولوية
            ->orderBy('min_spend', 'desc') // ثم الأعلى قيمة للحد الأدنى
            ->get();

        foreach ($rules as $rule) {

            // 2. حساب المبلغ والكمية المطابقة لشروط هذا العرض (Eligible)
            $eligibility = self::getEligibleAmountAndCount($rule, $items, $dbItems);

            // إذا كان العرض لمنتجات محددة، والسلة لا تحتوي عليها بتاتاً، نتجاوز هذا العرض
            if ($eligibility['amount'] == 0 && $rule->apply_to === PromotionApplyToEnum::SPECIFIC_ITEMS->value) {
                continue;
            }

            // 3. التحقق من الحد الأدنى بناءً على (المنتجات المشمولة فقط)
            if ($eligibility['amount'] < $rule->min_spend || $eligibility['count'] < $rule->min_item_count) {
                continue;
            }

            // 4. التحقق من الاستخدام الإجمالي للمتجر
            if ($rule->usage_limit_total !== null) {
                $totalUsages = PromotionRuleUsage::where('promotion_rule_id', $rule->id)->count();
                if ($totalUsages >= $rule->usage_limit_total) {
                    continue;
                }
            }

            // 5. التحقق من الاستخدام الخاص بالمستخدم
            if ($userId !== null && $rule->usage_limit_per_user !== null) {
                $userUsages = PromotionRuleUsage::where('promotion_rule_id', $rule->id)
                    ->where('user_id', $userId)
                    ->count();
                if ($userUsages >= $rule->usage_limit_per_user) {
                    continue;
                }
            }

            // إذا نجح في جميع الاختبارات، نرجعه كأفضل عرض!
            return ['rule' => $rule, 'eligible_amount' => $eligibility['amount']];
        }

        return null; // لم يتأهل لأي عرض
    }

    /**
     * تحسب المبلغ المالي وعدد القطع التي ينطبق عليها العرض بشكل دقيق
     */
    private static function getEligibleAmountAndCount(PromotionRule $rule, array $items, $dbItems): array
    {
        // إذا كان يطبق على كل السلة، نرجع إجمالي السلة
        if ($rule->apply_to === PromotionApplyToEnum::ENTIRE_ORDER->value) {
            return [
                'amount' => collect($items)->sum(fn($i) => $i['price'] * $i['quantity']),
                'count'  => collect($items)->sum('quantity')
            ];
        }

        $scopes = $rule->scopes;
        $eligibleSubtotal = 0;
        $eligibleCount = 0;

        foreach ($items as $itemData) {
            $item = $dbItems[$itemData['item_id']] ?? null;
            if (!$item) continue;

            $isMatch = false;
            foreach ($scopes as $scope) {
                // التحقق الذكي لدعم تعدد الأقسام والعلاقات المباشرة
                $matchFound = match ($scope->scope_type) {
                    'item'     => $item->id == $scope->scope_id,
                    'brand'    => $item->brand_id == $scope->scope_id,
                    'category' => $item->categories->contains('id', $scope->scope_id) || $item->category_id == $scope->scope_id,
                    default    => false
                };

                // إذا كان هذا الشرط عبارة عن "استثناء" (Exclusion) والمنتج ينطبق عليه، نستبعد المنتج فوراً
                if ($scope->is_exclusion && $matchFound) {
                    $isMatch = false;
                    break;
                }

                if ($matchFound) {
                    $isMatch = true;
                }
            }

            // إذا كان المنتج مطابقاً للشروط وغير مستثنى، نضيف قيمته وكميته
            if ($isMatch) {
                $eligibleSubtotal += ($itemData['price'] * $itemData['quantity']);
                $eligibleCount += $itemData['quantity'];
            }
        }

        return ['amount' => $eligibleSubtotal, 'count' => $eligibleCount];
    }

    /**
     * حساب القيمة المالية للخصم بناءً على نوعه (نسبة مئوية أو مبلغ ثابت)
     */
    public static function calculateRuleValue(PromotionRule $rule, float $baseAmount, float $shippingCost): float
    {
        $targetAmount = ($rule->benefit_target === PromotionBenefitTargetEnum::SHIPPING->value)
            ? $shippingCost
            : $baseAmount;

        if ($rule->benefit_type === PromotionBenefitTypeEnum::PERCENTAGE->value) {
            $discount = ($targetAmount * $rule->benefit_value) / 100;
            // لا تتجاوز الحد الأقصى للخصم إذا كان محدداً
            return $rule->max_discount_amount ? min($discount, $rule->max_discount_amount) : $discount;
        }

        return (float) $rule->benefit_value;
    }
}
