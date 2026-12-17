<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Comelec = 'comelec';
    case Voter = 'voter';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Comelec => 'COMELEC Officer',
            self::Voter => 'Voter',
        };
    }

    /** Roles that can be given to staff accounts. */
    public static function staff(): array
    {
        return [self::Admin, self::Comelec];
    }
}
