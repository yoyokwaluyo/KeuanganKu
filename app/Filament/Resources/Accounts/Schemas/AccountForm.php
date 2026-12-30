<?php

namespace App\Filament\Resources\Accounts\Schemas;

use App\Enums\AccountType;
use App\Filament\Forms\Components\AmountInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AccountForm
{
    public static function components(): array
    {
        return [
            TextInput::make('name')
                ->label('Nama Rekening')
                ->required()
                ->maxLength(100)
                ->placeholder('Contoh: BCA Suami, Cash Week #1'),

            Select::make('type')
                ->label('Jenis Rekening')
                ->options(
                    collect(AccountType::cases())
                        ->mapWithKeys(fn ($type) => [
                            $type->value => $type->label(),
                        ])
                        ->all()
                )
                ->required(),

            TextInput::make('account_number')
                ->label('Nomor Rekening')
                ->maxLength(50),

            AmountInput::make(
                'initial_balance',
                'Saldo Awal'
            ),

            DatePicker::make('opening_balance_date')
                ->label('Tanggal Saldo Awal')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->format('Y-m-d')
                ->required()
                ->default(now()),

            Textarea::make('description')
                ->label('Keterangan')
                ->rows(3)
                ->columnSpanFull(),

            Toggle::make('is_active')
                ->label('Aktif')
                ->default(true),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components(
            self::components()
        );
    }
}