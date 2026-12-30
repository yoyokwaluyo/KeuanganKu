<?php

namespace App\Filament\Widgets;

use App\Models\Account;
use App\Models\Household;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class AccountOverview extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Ringkasan Rekening';

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $tenant = Filament::getTenant();

        return $table
            ->query(
                Account::query()
                    ->when(
                        $tenant instanceof Household,
                        fn (Builder $query) => $query->where('household_id', $tenant->getKey()),
                        fn (Builder $query) => $query->whereRaw('1 = 0'),
                    )
                    ->where('is_active', true)
                    ->orderBy('name')
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Rekening')
                    // ->searchable()
                    ->weight('medium'),

                TextColumn::make('type')
                    ->label('Jenis Rekening')
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '-')
                    ->badge(),

                TextColumn::make('current_balance')
                    ->label('Saldo Saat Ini')
                    ->getStateUsing(fn (Account $record) => (float) $record->current_balance)
                    ->formatStateUsing(
                        fn ($state) => 'Rp ' . rtrim(
                            rtrim(number_format((float) $state, 2, ',', '.'), '0'),
                            ','
                        )
                    )
                    ->alignEnd()
                    ->weight('bold'),
            ])
            ->paginated(false)
            ->striped();
    }
}