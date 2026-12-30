<?php

namespace App\Enums;

enum AccountType: string
{
    case BANK = 'bank';
    case CASH = 'cash';
    case E_WALLET = 'e_wallet';
    case SAVINGS = 'savings';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::BANK => 'Bank',
            self::CASH => 'Cash',
            self::E_WALLET => 'E-Wallet',
            self::SAVINGS => 'Savings',
            self::OTHER => 'Other',
        };
    }
}