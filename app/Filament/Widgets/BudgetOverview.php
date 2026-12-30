<?php

namespace App\Filament\Widgets;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Household;
use App\Models\Transaction;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class BudgetOverview extends TableWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Realisasi Budget Bulan Ini';

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $tenant = Filament::getTenant();

        $period = now(config('app.timezone'))
            ->startOfMonth()
            ->toDateString();

        return $table
            ->query(
                Budget::query()
                    ->with('category')
                    ->where('household_id', $tenant instanceof Household
                        ? $tenant->getKey()
                        : 0
                    )
                    ->whereDate('period', $period)
                    ->orderBy('category_id')
            )
            ->columns([
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->weight('medium'),

                TextColumn::make('amount')
                    ->label('Budget')
                    ->formatStateUsing(fn ($state) => self::formatRupiah($state))
                    ->alignEnd(),

                TextColumn::make('realization')
                    ->label('Realisasi')
                    ->state(fn (Budget $record) => self::getRealization($record))
                    ->formatStateUsing(fn ($state) => self::formatRupiah($state))
                    ->alignEnd(),

                TextColumn::make('remaining')
                    ->label('Sisa Budget')
                    ->state(function (Budget $record) {
                        return (float) $record->amount
                            - self::getRealization($record);
                    })
                    ->formatStateUsing(fn ($state) => self::formatRupiah($state))
                    ->color(fn ($state) => $state >= 0 ? 'success' : 'danger')
                    ->weight('bold')
                    ->alignEnd(),

                TextColumn::make('usage')
                    ->label('Penggunaan')
                    ->state(function (Budget $record) {
                        $budget = (float) $record->amount;

                        if ($budget <= 0) {
                            return 0;
                        }

                        return (self::getRealization($record) / $budget) * 100;
                    })
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 1, ',', '.') . '%')
                    ->badge()
                    ->color(fn ($state) => match (true) {
                        $state >= 100 => 'danger',
                        $state >= 80 => 'warning',
                        default => 'success',
                    })
                    ->alignCenter(),
            ])
            ->paginated(false)
            ->striped();
    }

    private static function getRealization(Budget $record): float
    {
        return (float) Transaction::query()
            ->where('household_id', $record->household_id)
            ->where('category_id', $record->category_id)
            ->where('type', TransactionType::EXPENSE->value)
            ->where('status', TransactionStatus::POSTED->value)
            ->whereBetween('transaction_date', [
                now(config('app.timezone'))->startOfMonth(),
                now(config('app.timezone'))->endOfMonth(),
            ])
            ->sum('amount');
    }

    private static function formatRupiah(mixed $amount): string
    {
        return 'Rp ' . rtrim(
            rtrim(number_format((float) $amount, 2, ',', '.'), '0'),
            ','
        );
    }
}