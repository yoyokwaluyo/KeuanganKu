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

    public function color(): string
    {
        return match ($this) {
            self::BANK => 'success',  // Hijau
            self::CASH => 'info',    // Biru
            self::E_WALLET => 'danger', // Kuning/Oranye (sesuaikan nama case Anda)
            self::SAVINGS => 'primary', // Amber/Primary
            self::OTHER => 'gray',      // Abu-abu
        };
    }
}