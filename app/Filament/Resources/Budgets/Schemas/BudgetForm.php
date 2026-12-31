<?php

namespace App\Filament\Resources\Budgets\Schemas;

use App\Filament\Forms\Components\AmountInput;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class BudgetForm
{
    public static function components(): array
    {
        return [
            Select::make('category_id')
                ->label('Kategori Pengeluaran')
                ->options(function (): array {
                    $tenant = Filament::getTenant();

                    if (! $tenant) {
                        return [];
                    }

                    return $tenant->categories()
                        ->where('type', 'expense')
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all();
                })
                ->searchable()
                ->native(false)
                ->required(),

            DatePicker::make('period')
                ->label('Bulan Anggaran')
                ->native(false)
                ->displayFormat('F Y')
                ->format('Y-m-d')
                ->default(now()->startOfMonth())
                ->minDate(now()->startOfMonth())
                ->required()
                ->helperText(
                    'Anggaran hanya dapat dibuat untuk bulan berjalan atau bulan berikutnya.'
                ),

            AmountInput::make('amount', 'Nominal Anggaran'),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::components());
    }
}