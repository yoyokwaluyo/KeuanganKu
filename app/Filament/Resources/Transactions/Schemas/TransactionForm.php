<?php

namespace App\Filament\Resources\Transactions\Schemas;

use App\Filament\Forms\Components\AmountInput;
use App\Models\Account;
use App\Models\Category;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Set;

class TransactionForm
{
    public static function components(): array
    {
        return [
            ToggleButtons::make('type')
                ->label('Jenis Kategori')
                ->options([
                    'income' => 'Pemasukan',
                    'expense' => 'Pengeluaran',
                    'transfer' => 'Transfer',
                ])
                ->icons([
                    'income' => 'heroicon-o-arrow-trending-up',
                    'expense' => 'heroicon-o-arrow-trending-down',
                    'transfer' => 'heroicon-o-arrows-right-left'
                ])
                ->colors([
                    'income' => 'success',
                    'expense' => 'danger',
                    'transfer' => 'info'
                ])
                ->inline()
                ->default('expense')
                ->required()
                ->live()
                ->afterStateUpdated(function (Set $set) {
                    $set('parent_id', null);
                }),

            DateTimePicker::make('transaction_date')
                ->label('Tanggal dan Waktu Transaksi')
                ->native(false)
                ->displayFormat('d/m/Y H:i')
                ->seconds(false)
                ->timezone('Asia/Jakarta')
                ->default(now('Asia/Jakarta'))
                ->required()
                ->helperText('Gunakan tanggal dan waktu transaksi sebenarnya.'),

            Select::make('account_id')
                ->label(fn (Get $get): string =>
                    $get('type') === 'transfer'
                        ? 'Rekening Sumber'
                        : 'Rekening'
                )
                ->options(function (): array {
                    $tenant = Filament::getTenant();

                    if (! $tenant) {
                        return [];
                    }

                    return $tenant->accounts()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all();
                })
                ->searchable()
                ->native(false)
                ->required()
                ->live(),

            Select::make('to_account_id')
                ->label('Rekening Tujuan')
                ->options(function (Get $get): array {
                    $tenant = Filament::getTenant();

                    if (! $tenant) {
                        return [];
                    }

                    return $tenant->accounts()
                        ->where('is_active', true)
                        ->where('id', '!=', $get('account_id'))
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all();
                })
                ->searchable()
                ->native(false)
                ->required(fn (Get $get): bool =>
                    $get('type') === 'transfer'
                )
                ->visible(fn (Get $get): bool =>
                    $get('type') === 'transfer'
                ),

            Select::make('category_id')
                ->label('Kategori')
                ->options(function (Get $get): array {
                    $tenant = Filament::getTenant();
                    $type = $get('type');

                    if (! $tenant || ! in_array($type, ['income', 'expense'], true)) {
                        return [];
                    }

                    return Category::query()
                        ->where('household_id', $tenant->getKey())
                        ->where('type', $type)
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all();
                })
                ->searchable()
                ->native(false)
                ->required(fn (Get $get): bool =>
                    in_array($get('type'), ['income', 'expense'], true)
                )
                ->visible(fn (Get $get): bool =>
                    in_array($get('type'), ['income', 'expense'], true)
                ),

            AmountInput::make('amount', 'Nominal'),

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