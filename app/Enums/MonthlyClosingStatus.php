<?php

namespace App\Enums;

enum MonthlyClosingStatus: string
{
    case OPEN = 'open';
    case LOCKED = 'locked';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Open',
            self::LOCKED => 'Locked',
        };
    }
}