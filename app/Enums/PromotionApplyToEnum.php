<?php

namespace App\Enums;

enum PromotionApplyToEnum: string
{
    case ENTIRE_ORDER = 'entire_order';
    case SPECIFIC_ITEMS = 'specific_items';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
