<?php

namespace App\Filament\Resources\MonthlyClosings\Tables;

use App\Enums\MonthlyClosingStatus;
use App\Models\Household;
use App\Models\MonthlyClosing;
use App\Services\MonthlyClosingService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class MonthlyClosingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('period', 'desc')
            ->columns([

                TextColumn::make('period')
                    ->label('Periode')
                    ->formatStateUsing(fn ($state) => Carbon::parse($state)
                        ->translatedFormat('F Y'))
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('total_income')
                    ->label('Total Pemasukan')
                    ->formatStateUsing(fn ($state) => self::formatRupiah($state))
                    ->alignEnd()
                    ->color('success')
                    ->sortable(),

                TextColumn::make('total_expense')
                    ->label('Total Pengeluaran')
                    ->formatStateUsing(fn ($state) => self::formatRupiah($state))
                    ->alignEnd()
                    ->color('danger')
                    ->sortable(),

                TextColumn::make('net_cashflow')
                    ->label('Net Cashflow')
                    ->formatStateUsing(fn ($state) => self::formatRupiah($state))
                    ->alignEnd()
                    ->weight('semibold')
                    ->color(fn ($state) => (float) $state >= 0 ? 'success' : 'danger')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof MonthlyClosingStatus
                        ? $state->label()
                        : MonthlyClosingStatus::from($state)->label())
                    ->color(fn ($state) => (
                        $state === MonthlyClosingStatus::LOCKED ||
                        $state === MonthlyClosingStatus::LOCKED->value
                    ) ? 'success' : 'warning'),

                TextColumn::make('closedBy.name')
                    ->label('Ditutup Oleh')
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('closed_at')
                    ->label('Tanggal Tutup')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('reopenedBy.name')
                    ->label('Dibuka Kembali Oleh')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('reopened_at')
                    ->label('Tanggal Dibuka Kembali')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

            ])
            ->recordActions([

                Action::make('reopen')
                    ->label('Buka Kembali')
                    ->icon('heroicon-o-lock-open')
                    ->color('warning')
                    ->visible(fn (MonthlyClosing $record): bool =>
                        self::canManageClosing()
                        && $record->status === MonthlyClosingStatus::LOCKED
                    )
                    ->modalHeading('Buka Kembali Periode')
                    ->modalDescription(fn (MonthlyClosing $record) =>
                        'Anda akan membuka kembali periode ' .
                        Carbon::parse($record->period)->translatedFormat('F Y') .
                        '. Pastikan alasan pembukaan kembali sudah jelas.'
                    )
                    ->schema([
                        Textarea::make('reason')
                            ->label('Alasan Pembukaan Kembali')
                            ->placeholder('Tuliskan alasan membuka kembali periode ini...')
                            ->rows(4)
                            ->required()
                            ->minLength(10)
                            ->maxLength(1000),
                    ])
                    ->modalSubmitActionLabel('Buka Kembali')
                    ->requiresConfirmation()
                    ->action(function (
                        MonthlyClosing $record,
                        array $data
                    ): void {
                        $tenant = Filament::getTenant();

                        abort_unless($tenant instanceof Household, 403);

                        try {
                            app(MonthlyClosingService::class)->reopen(
                                $tenant,
                                $record,
                                $data['reason']
                            );

                            Notification::make()
                                ->success()
                                ->title('Periode Berhasil Dibuka')
                                ->body('Periode sekarang dapat digunakan kembali untuk transaksi.')
                                ->send();

                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('Gagal Membuka Periode')
                                ->body(
                                    collect($exception->errors())
                                        ->flatten()
                                        ->first() ?? 'Terjadi kesalahan.'
                                )
                                ->send();

                            throw $exception;
                        }
                    }),

            ])
            ->emptyStateHeading('Belum Ada Data Tutup Buku')
            ->emptyStateDescription(
                'Belum ada periode keuangan yang ditutup.'
            )
            ->emptyStateIcon('heroicon-o-calendar-days');
    }

    private static function canManageClosing(): bool
    {
        $tenant = Filament::getTenant();
        $userId = Filament::auth()->id();

        if (! $tenant instanceof Household || ! $userId) {
            return false;
        }

        return $tenant->members()
            ->where('user_id', $userId)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();
    }

    private static function formatRupiah(mixed $amount): string
    {
        return 'Rp ' . rtrim(
            rtrim(number_format((float) $amount, 2, ',', '.'), '0'),
            ','
        );
    }
}