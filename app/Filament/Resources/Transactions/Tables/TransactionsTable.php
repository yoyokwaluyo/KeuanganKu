<?php

namespace App\Filament\Resources\Transactions\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Models\Transaction;
use App\Models\Household;
use App\Services\TransactionService;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use App\Models\MonthlyClosing;
use App\Enums\MonthlyClosingStatus;

class TransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('transaction_date')
                    ->label('Tanggal Transaksi')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match (
                        $state instanceof \BackedEnum
                            ? $state->value
                            : $state
                    ) {
                        'income' => 'Pemasukan',
                        'expense' => 'Pengeluaran',
                        'transfer' => 'Transfer',
                        default => '-',
                    })
                    ->color(fn ($state) => match (
                        $state instanceof \BackedEnum
                            ? $state->value
                            : $state
                    ) {
                        'income' => 'success',
                        'expense' => 'danger',
                        'transfer' => 'info',
                        default => 'gray',
                    }),
                
                TextColumn::make('account.name')
                    ->label('Rekening Sumber')
                    ->searchable(),

                TextColumn::make('toAccount.name')
                    ->label('Rekening Tujuan')
                    ->placeholder('-'),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->placeholder('-'),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(
                        fn ($state) => 'Rp ' . number_format(
                            (float) $state,
                            2, ',', '.'
                        )
                    )
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Keterangan')
                    ->limit(35)
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match (
                        $state instanceof \BackedEnum
                            ? $state->value
                            : $state
                    ) {
                        'posted' => 'Aktif',
                        'void' => 'Dibatalkan',
                        default => '-',
                    })
                    ->color(fn ($state) => match (
                        $state instanceof \BackedEnum
                            ? $state->value
                            : $state
                    ) {
                        'posted' => 'success',
                        'void' => 'danger',
                        default => 'gray',
                    })
                    ->icon(fn ($state) => match (
                        $state instanceof \BackedEnum
                            ? $state->value
                            : $state
                    ) {
                        'posted' => 'heroicon-m-check-circle',
                        'void' => 'heroicon-m-x-circle',
                        default => null,
                    }),

                TextColumn::make('period_status')
                    ->label('Status Periode')
                    ->state(function (Transaction $record): string {
                        $period = $record->transaction_date->copy()->startOfMonth();

                        $isLocked = MonthlyClosing::query()
                            ->where('household_id', $record->household_id)
                            ->whereDate('period', $period->toDateString())
                            ->where('status', MonthlyClosingStatus::LOCKED->value)
                            ->exists();

                        return $isLocked ? 'Periode Ditutup' : 'Periode Terbuka';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Periode Ditutup' => 'danger',
                        'Periode Terbuka' => 'success',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        'Periode Ditutup' => 'heroicon-m-lock-closed',
                        'Periode Terbuka' => 'heroicon-m-lock-open',
                        default => 'heroicon-m-question-mark-circle',
                    }),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis Transaksi')
                    ->options([
                        'income' => 'Pemasukan',
                        'expense' => 'Pengeluaran',
                        'transfer' => 'Transfer',
                    ]),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'posted' => 'Posted',
                        'void' => 'Void',
                    ]),
            ])
            
            ->recordActions([

                ActionGroup::make([
                    EditAction::make()
                        ->label('Edit')
                        ->modalWidth('2xl')
                        ->visible(fn (Transaction $record): bool =>
                            $record->status->value === 'posted'
                        )
                        ->schema(
                            \App\Filament\Resources\Transactions\Schemas\TransactionForm::components()
                        )
                        ->using(function (
                            Transaction $record,
                            array $data
                        ): Transaction {
                            $tenant = Filament::getTenant();

                            abort_unless($tenant instanceof Household, 403);

                            return app(TransactionService::class)
                                ->update($tenant, $record, $data);
                        }),

                    Action::make('void')
                        ->label('Batalkan')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Batalkan Transaksi')
                        ->modalDescription(
                            'Transaksi yang dibatalkan tetap tersimpan dalam riwayat, tetapi tidak lagi dihitung dalam saldo rekening.'
                        )
                        ->modalSubmitActionLabel('Ya, Batalkan')
                        ->visible(fn (Transaction $record): bool =>
                            $record->status->value === 'posted'
                        )
                        ->action(function (Transaction $record): void {
                            $tenant = Filament::getTenant();

                            abort_unless($tenant instanceof Household, 403);

                            app(TransactionService::class)->void(
                                $tenant,
                                $record
                            );

                            Notification::make()
                                ->success()
                                ->title('Transaksi Berhasil Dibatalkan')
                                ->body('Status transaksi sekarang Dibatalkan.')
                                ->send();
                        }),
                ]),

            ])
            ->defaultSort('transaction_date', 'desc');
    }
}