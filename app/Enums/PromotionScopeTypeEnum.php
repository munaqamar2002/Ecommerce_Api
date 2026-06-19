<?php

namespace App\Enums;

enum PromotionScopeTypeEnum: string
{
    case CATEGORY = 'category';
    case BRAND = 'brand';
    case ITEM = 'item';
    case USER_CATEGORY = 'user_category';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
