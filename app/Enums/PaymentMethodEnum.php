<?php

namespace App\Enums;

enum PaymentMethodEnum: string
{
    case CASH = 'cash';
    case SHAM_CASH = 'sham_cash';
}
