<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case CASH = 'CASH';
    case BANK_TRANSFER = 'BANK_TRANSFER';
    case UPI = 'UPI';
    case CHEQUE = 'CHEQUE';
    case ONLINE = 'ONLINE';
}
