<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Owner = 'owner';
    case Staff = 'staff';

    public function isBusinessRole(): bool
    {
        return $this === self::Owner || $this === self::Staff;
    }
}
