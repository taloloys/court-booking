<?php

namespace App\Enums;

enum UserRole: string
{
    case BusinessOwner = 'business_owner';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::BusinessOwner => 'Business Owner',
            self::SuperAdmin => 'Super Admin',
        };
    }
}
