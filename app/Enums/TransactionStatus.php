<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case POSTED = 'posted';
    case VOID = 'void';

    public function label(): string
    {
        return match ($this) {
            self::POSTED => 'Posted',
            self::VOID => 'Void',
        };
    }
}