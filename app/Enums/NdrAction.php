<?php

namespace App\Enums;

enum NdrAction: string
{
    case REATTEMPT = 'reattempt';
    case RTO = 'rto';
    case HOLD = 'hold';
    case ADDRESS_CORRECTION = 'address_correction';
}
