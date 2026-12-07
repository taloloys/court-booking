<?php

namespace App\Enums;

enum UserRole: string
{
    case BusinessOwner = 'business_owner';
    case BusinessStaff = 'business_staff';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::BusinessOwner => 'Business Owner',
            self::BusinessStaff => 'Business Staff',
            self::SuperAdmin => 'Super Admin',
        };
    }

    public function isBusinessTier(): bool
    {
        return in_array($this, [self::BusinessOwner, self::BusinessStaff], true);
    }
}
