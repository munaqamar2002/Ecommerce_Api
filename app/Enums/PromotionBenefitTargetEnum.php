<?php

namespace App\Enums;

enum PromotionBenefitTargetEnum: string
{
    case SUBTOTAL = 'subtotal';
    case SHIPPING = 'shipping';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
