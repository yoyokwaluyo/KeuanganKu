<?php

namespace App\Filament\Resources\Transactions\Tables;

use App\Enums\MonthlyClosingStatus;
use App\Filament\Resources\Transactions\Schemas\TransactionForm;
use App\Models\Household;
use App\Models\MonthlyClosing;
use App\Models\Transaction;
use App\Services\TransactionService;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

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
                            2,
                            ',',
                            '.'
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
                        $period = $record->transaction_date
                            ->copy()
                            ->startOfMonth();

                        $isLocked = MonthlyClosing::query()
                            ->where(
                                'household_id',
                                $record->household_id
                            )
                            ->whereDate(
                                'period',
                                $period->toDateString()
                            )
                            ->where(
                                'status',
                                MonthlyClosingStatus::LOCKED->value
                            )
                            ->exists();

                        return $isLocked
                            ? 'Periode Ditutup'
                            : 'Periode Terbuka';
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
                        'posted' => 'Aktif',
                        'void' => 'Dibatalkan',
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
                        ->schema(TransactionForm::components())
                        ->using(function (
                            Transaction $record,
                            array $data
                        ): Transaction {
                            $tenant = Filament::getTenant();

                            abort_unless(
                                $tenant instanceof Household,
                                403
                            );

                            return app(TransactionService::class)
                                ->update($tenant, $record, $data);
                        }),

                    DeleteAction::make()
                        ->label('Hapus')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Hapus Transaksi')
                        ->modalDescription(
                            'Transaksi akan dihapus secara permanen dan tidak dapat dikembalikan. Saldo rekening akan menyesuaikan secara otomatis.'
                        )
                        ->modalSubmitActionLabel('Ya, Hapus')
                        ->visible(fn (Transaction $record): bool =>
                            $record->status->value === 'posted'
                        )
                        ->using(function (Transaction $record): void {
                            $tenant = Filament::getTenant();

                            abort_unless(
                                $tenant instanceof Household,
                                403
                            );

                            app(TransactionService::class)->delete(
                                $tenant,
                                $record
                            );
                        })
                        ->after(function (): void {
                            Notification::make()
                                ->success()
                                ->title('Transaksi Berhasil Dihapus')
                                ->body('Transaksi telah dihapus dan saldo rekening diperbarui.')
                                ->duration(5000)
                                ->send();
                        }),

                ]),
            ])
            ->defaultSort('transaction_date', 'desc');
    }
}