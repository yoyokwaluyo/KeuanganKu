<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\TextInput;

class AmountInput
{
    public static function make(string $name, string $label = 'Nominal'): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->formatStateUsing(function ($state) {
                if ($state === null || $state === '') {
                    return null;
                }

                // Format database menjadi tampilan Indonesia.
                // 1000000.00 -> 1.000.000
                // 55000.00   -> 55.000
                // 1500000.50 -> 1.500.000,5

                $value = number_format((float) $state, 2, ',', '.');

                return rtrim(rtrim($value, '0'), ',');
            })
            ->mutateStateForValidationUsing(
                fn ($state) => self::normalizeAmount($state)
            )
            ->mutateDehydratedStateUsing(
                fn ($state) => self::normalizeAmount($state)
            )
            ->inputMode('decimal')
            ->prefix('Rp')
            ->placeholder('1.000')
            ->required();
    }

    private static function normalizeAmount(mixed $state): ?string
    {
        if ($state === null || trim((string) $state) === '') {
            return null;
        }

        // Hilangkan pemisah ribuan.
        $value = str_replace('.', '', (string) $state);

        // Ubah koma desimal menjadi titik.
        $value = str_replace(',', '.', $value);

        return $value;
    }
}