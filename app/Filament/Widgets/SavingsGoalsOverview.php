<?php

namespace App\Filament\Widgets;

use App\Models\Household;
use App\Models\SavingsGoal;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class SavingsGoalsOverview extends TableWidget
{
    protected static ?int $sort = 5;

    protected static ?string $heading = 'Ringkasan Target Tabungan';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $tenant = Filament::getTenant();

        return $table
            ->query(
                SavingsGoal::query()
                    ->withSum([
                        'contributions as total_contributions' => fn (Builder $query) =>
                            $query->where('type', 'contribution'),
                    ], 'amount')
                    ->withSum([
                        'contributions as total_withdrawals' => fn (Builder $query) =>
                            $query->where('type', 'withdrawal'),
                    ], 'amount')
                    ->when(
                        $tenant instanceof Household,
                        fn (Builder $query) => $query->where(
                            'household_id',
                            $tenant->getKey()
                        ),
                        fn (Builder $query) => $query->whereRaw('1 = 0'),
                    )
                    ->orderBy('target_date')
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Tujuan Tabungan')
                    // ->searchable()
                    ->weight('medium'),

                TextColumn::make('target_amount')
                    ->label('Target Dana')
                    ->formatStateUsing(fn ($state) => self::formatRupiah($state))
                    ->alignEnd(),

                TextColumn::make('collected')
                    ->label('Dana Terkumpul')
                    ->state(fn (SavingsGoal $record) => self::getCollected($record))
                    ->formatStateUsing(fn ($state) => self::formatRupiah($state))
                    ->alignEnd(),

                TextColumn::make('remaining')
                    ->label('Sisa Target')
                    ->state(fn (SavingsGoal $record) => max(
                        0,
                        (float) $record->target_amount - self::getCollected($record)
                    ))
                    ->formatStateUsing(fn ($state) => self::formatRupiah($state))
                    ->alignEnd(),

                TextColumn::make('progress')
                    ->label('Pencapaian')
                    ->state(function (SavingsGoal $record) {
                        $target = (float) $record->target_amount;

                        if ($target <= 0) {
                            return 0;
                        }

                        return (self::getCollected($record) / $target) * 100;
                    })
                    ->formatStateUsing(
                        fn ($state) => number_format((float) $state, 1, ',', '.') . '%'
                    )
                    ->badge()
                    ->color(fn ($state) => match (true) {
                        $state >= 100 => 'success',
                        $state >= 75 => 'info',
                        $state >= 40 => 'warning',
                        default => 'gray',
                    })
                    ->alignCenter(),

                TextColumn::make('target_date')
                    ->label('Target Tanggal')
                    ->date('d M Y')
                    ->placeholder('-'),
            ])
            ->paginated(false)
            ->striped();
    }

    private static function getCollected(SavingsGoal $record): float
    {
        return (float) ($record->total_contributions ?? 0)
            - (float) ($record->total_withdrawals ?? 0);
    }

    private static function formatRupiah(mixed $amount): string
    {
        return 'Rp ' . rtrim(
            rtrim(number_format((float) $amount, 2, ',', '.'), '0'),
            ','
        );
    }
}