<?php

namespace App\Enums;

enum UserRole: string
{
    case CourtOwner = 'court_owner';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::CourtOwner => 'Court Owner',
            self::SuperAdmin => 'Super Admin',
        };
    }
}
