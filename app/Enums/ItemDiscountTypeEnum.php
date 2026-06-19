<?php

namespace App\Enums;

enum ItemDiscountTypeEnum: string
{
    case percentage = 'percentage';
    case fixed         = 'fixed';
    case none       = 'none';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
