<?php

namespace App\Enums;

enum SenderType: string
{
    case REGISTERED = 'REGISTERED';
    case WALK_IN = 'WALK_IN';
    case CUSTOMER_APP = 'CUSTOMER_APP';
    case INTRACITY = 'INTRACITY';
    case API = 'API';
    case MARKETPLACE = 'MARKETPLACE';

    public function label(): string
    {
        return match ($this) {
            self::REGISTERED => 'Existing Customer',
            self::WALK_IN => 'Walk-in Customer',
            self::CUSTOMER_APP => 'Customer App',
            self::INTRACITY => 'Intracity',
            self::API => 'API',
            self::MARKETPLACE => 'Marketplace',
        };
    }
}
