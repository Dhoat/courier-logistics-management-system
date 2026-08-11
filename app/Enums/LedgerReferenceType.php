<?php

namespace App\Enums;

enum LedgerReferenceType: string
{
    case INVOICE = 'INVOICE';
    case PAYMENT = 'PAYMENT';
    case COD_SETTLEMENT = 'COD_SETTLEMENT';
    case RTO_CHARGE = 'RTO_CHARGE';
}
