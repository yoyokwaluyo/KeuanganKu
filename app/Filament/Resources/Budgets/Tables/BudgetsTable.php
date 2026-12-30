<?php

namespace App\Filament\Resources\Budgets\Tables;

use App\Models\Budget;
use App\Models\Household;
use App\Models\Transaction;
use App\Services\BudgetService;
use Carbon\Carbon;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\ActionGroup;

class BudgetsTable
{
    private static function formatRupiah(mixed $value): string
    {
        return 'Rp ' . rtrim(
            rtrim(number_format((float) $value, 2, ',', '.'), '0'),
            ','
        );
    }

    private static function getRealization(Budget $record): float
    {
        $start = Carbon::parse($record->period)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return (float) Transaction::query()
            ->where('household_id', $record->household_id)
            ->where('category_id', $record->category_id)
            ->where('type', 'expense')
            ->where('status', 'posted')
            ->whereBetween('transaction_date', [
                $start->startOfDay(),
                $end->endOfDay(),
            ])
            ->sum('amount');
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('period')
                    ->label('Bulan')
                    ->date('F Y')
                    ->sortable(),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('amount')
                    ->label('Anggaran')
                    ->formatStateUsing(
                        fn ($state) => self::formatRupiah($state)
                    )
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('realization')
                    ->label('Realisasi')
                    ->state(fn (Budget $record) =>
                        self::getRealization($record)
                    )
                    ->formatStateUsing(
                        fn ($state) => self::formatRupiah($state)
                    )
                    ->alignEnd(),

                TextColumn::make('remaining')
                    ->label('Sisa Anggaran')
                    ->state(fn (Budget $record) =>
                        (float) $record->amount
                        - self::getRealization($record)
                    )
                    ->formatStateUsing(
                        fn ($state) => self::formatRupiah($state)
                    )
                    ->color(fn ($state) =>
                        (float) $state < 0 ? 'danger' : 'success'
                    )
                    ->alignEnd(),

                TextColumn::make('usage')
                    ->label('Pemakaian')
                    ->state(function (Budget $record) {
                        $amount = (float) $record->amount;

                        if ($amount <= 0) {
                            return '0%';
                        }

                        $percentage = (
                            self::getRealization($record) / $amount
                        ) * 100;

                        return number_format($percentage, 1, ',', '.') . '%';
                    })
                    ->badge()
                    ->color(function (Budget $record) {
                        $percentage = (
                            self::getRealization($record)
                            / max((float) $record->amount, 1)
                        ) * 100;

                        return match (true) {
                            $percentage >= 100 => 'danger',
                            $percentage >= 80 => 'warning',
                            default => 'success',
                        };
                    }),
            ])
            ->filters([
                SelectFilter::make('period')
                    ->label('Bulan')
                    ->options(function (): array {
                        $tenant = Filament::getTenant();

                        if (! $tenant) {
                            return [];
                        }

                        return Budget::query()
                            ->where('household_id', $tenant->getKey())
                            ->select('period')
                            ->distinct()
                            ->orderByDesc('period')
                            ->pluck('period')
                            ->mapWithKeys(function ($period) {
                                $date = Carbon::parse($period)->toDateString();

                                return [
                                    $date => Carbon::parse($date)
                                        ->translatedFormat('F Y'),
                                ];
                            })
                            ->all();
                    })
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereDate(
                            'period',
                            $data['value']
                        );
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->label('Edit')
                        ->modalWidth('lg')
                        ->schema(
                            \App\Filament\Resources\Budgets\Schemas\BudgetForm::components()
                        )
                        ->using(function (
                            Budget $record,
                            array $data
                        ): Budget {
                            $tenant = Filament::getTenant();
    
                            abort_unless($tenant instanceof Household, 403);
    
                            return app(BudgetService::class)
                                ->update($tenant, $record, $data);
                        }),
                ])
            ])
            ->defaultSort('period', 'desc');
    }
}