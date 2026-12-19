<?php

namespace App\Enums;

enum Role: string
{
    case CLUB_ADMIN = 'club-admin';
    case COACH = 'coach';
    case SUPERADMIN = 'super-admin';
    case PLAYER = 'player';

    /**
     * Whether a User holding this role may give $role to someone else,
     * such as through an Invitation: only to their own role or one below it.
     */
    public function canGrant(Role $role): bool
    {
        return $this->rank() >= $role->rank();
    }

    private function rank(): int
    {
        return match ($this) {
            self::SUPERADMIN => 3,
            self::CLUB_ADMIN => 2,
            self::COACH => 1,
            self::PLAYER => 0,
        };
    }
}
