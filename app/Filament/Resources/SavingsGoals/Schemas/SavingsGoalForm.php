<?php

namespace App\Filament\Resources\SavingsGoals\Schemas;

use App\Filament\Forms\Components\AmountInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SavingsGoalForm
{
    public static function components(): array
    {
        return [
            TextInput::make('name')
                ->label('Nama Target Tabungan')
                ->required()
                ->maxLength(150)
                ->placeholder('Contoh: Dana Liburan Keluarga'),

            AmountInput::make(
                'target_amount',
                'Nominal Target'
            ),

            DatePicker::make('target_date')
                ->label('Tanggal Target')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->format('Y-m-d')
                ->nullable()
                ->helperText('Opsional. Tentukan kapan target ingin tercapai.'),

            Textarea::make('description')
                ->label('Keterangan')
                ->rows(3)
                ->maxLength(1000)
                ->columnSpanFull(),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::components());
    }
}