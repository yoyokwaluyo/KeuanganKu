<?php

namespace App\Filament\Widgets;

use App\Models\Account;
use App\Models\Household;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use App\Enums\AccountType;

class AccountOverview extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Ringkasan Rekening';

    protected int|string|array $columnSpan = 1;

    private static function formatRupiah(mixed $amount): string
    {
        return 'Rp ' . rtrim(
            rtrim(number_format((float) $amount, 2, ',', '.'), '0'),
            ','
        );
    }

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
                    ->whereIn('id', function ($sub) use ($tenant) {
                        $sub->selectRaw('MIN(id)')
                            ->from('accounts')
                            ->where('is_active', true)
                            ->when(
                                $tenant instanceof Household,
                                fn ($q) => $q->where('household_id', $tenant->getKey()),
                                fn ($q) => $q->whereRaw('1 = 0'),
                            )
                            ->groupBy('type');
                    })
                    ->orderBy('type')
            )
            ->columns([
                TextColumn::make('type')
                    ->label('Jenis Rekening')
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '-')
                    ->badge()
                    ->color(fn ($state) => $state instanceof AccountType ? $state->color() : 'gray'),

                TextColumn::make('total_balance')
                    ->label('Total Saldo')
                    ->getStateUsing(function (Account $record) use ($tenant): float {
                        if (! $tenant instanceof Household) {
                            return 0;
                        }

                        return Account::query()
                            ->where('household_id', $tenant->getKey())
                            ->where('is_active', true)
                            ->where('type', $record->type)
                            ->get()
                            ->sum(fn (Account $account) => (float) $account->current_balance);
                    })
                    ->formatStateUsing(fn ($state) => self::formatRupiah($state))
                    ->alignEnd()
                    ->weight('bold'),
            ])
            ->recordAction('viewDetail')
            ->recordActions([
                Action::make('viewDetail')
                    ->label('View Detail')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (Account $record) => 'Daftar Rekening: ' . ($record->type?->label() ?? 'Lainnya'))
                    ->modalWidth('lg')
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->modalContent(function (Account $record) use ($tenant): View {
                        $accounts = $tenant instanceof Household
                            ? Account::query()
                                ->where('household_id', $tenant->getKey())
                                ->where('is_active', true)
                                ->where('type', $record->type)
                                ->orderBy('name')
                                ->get()
                            : collect();

                        $totalBalance = $accounts->sum(
                            fn (Account $account) => (float) $account->current_balance
                        );

                        return view(
                            'filament.widgets.account-type-detail',
                            [
                                'typeLabel' => $record->type?->label() ?? 'Lainnya',
                                'accounts' => $accounts,
                                'totalBalance' => $totalBalance,
                                'formatRupiah' => fn ($val) => self::formatRupiah($val),
                            ]
                        );
                    }),
            ])
            ->paginated(false)
            ->striped();
    }
}