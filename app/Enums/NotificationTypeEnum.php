<?php

namespace App\Enums;

enum NotificationTypeEnum: string
{
    case CHANGE_STATUS = 'changeStatus';
    case ORDER         = 'order';
    case BUNDLED       = 'bundled';
    case BROADCAST     = 'broadcast';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
