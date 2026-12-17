<?php

namespace App\Enums;

enum ElectionStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Closed = 'closed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Tone used by the <x-badge> component. */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Active => 'primary',
            self::Closed => 'dark',
        };
    }
}
