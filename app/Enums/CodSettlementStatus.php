<?php

namespace App\Enums;

enum CodSettlementStatus: string
{
    case PENDING = 'PENDING';
    case PROCESSING = 'PROCESSING';
    case SETTLED = 'SETTLED';
    case FAILED = 'FAILED';
    case CANCELLED = 'CANCELLED';
}
