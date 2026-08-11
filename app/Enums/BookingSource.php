<?php

namespace App\Enums;

enum BookingSource: string
{
    case ADMIN_PANEL = 'ADMIN_PANEL';
    case PUBLIC_WEBSITE = 'PUBLIC_WEBSITE';
    case CUSTOMER_APP = 'CUSTOMER_APP';
    case INTRACITY_APP = 'INTRACITY_APP';
    case API = 'API';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN_PANEL => 'Admin Panel',
            self::PUBLIC_WEBSITE => 'Public Website',
            self::CUSTOMER_APP => 'Customer App',
            self::INTRACITY_APP => 'Intracity App',
            self::API => 'API',
        };
    }
}
