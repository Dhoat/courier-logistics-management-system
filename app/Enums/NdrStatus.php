<?php

namespace App\Enums;

enum NdrStatus: string
{
    case OPEN = 'open';
    case PENDING_CUSTOMER_RESPONSE = 'pending_customer_response';
    case RESOLVED = 'resolved';
    case CONVERTED_TO_RTO = 'converted_to_rto';
}
