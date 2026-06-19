<?php

namespace App\Enums;

enum ResourceTypeEnum: string
{
    case ORDER   = 'order';
    case BRAND   = 'brand';
    case BUNDLED = 'bundled'; // Kept your exact spelling
    case ITEM    = 'item';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
