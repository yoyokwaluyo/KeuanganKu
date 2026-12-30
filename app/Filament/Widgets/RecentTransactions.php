<?php

namespace App\Filament\Widgets;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Household;
use App\Models\Transaction;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentTransactions extends TableWidget
{
    protected static ?int $sort = 6;

    protected static ?string $heading = 'Transaksi Terbaru';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $tenant = Filament::getTenant();

        return $table
            ->query(
                Transaction::query()
                    ->with(['account', 'toAccount', 'category'])
                    ->when(
                        $tenant instanceof Household,
                        fn (Builder $query) => $query->where(
                            'household_id',
                            $tenant->getKey()
                        ),
                        fn (Builder $query) => $query->whereRaw('1 = 0'),
                    )
                    ->orderByDesc('transaction_date')
                    ->orderByDesc('id')
            )
            ->columns([
                TextColumn::make('transaction_date')
                    ->label('Tanggal & Waktu')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->size('sm')
                    ->color('gray'),

                TextColumn::make('description')
                    ->label('Keterangan')
                    ->placeholder('-')
                    ->limit(35)
                    ->wrap()
                    ->size('sm'),

                TextColumn::make('type')
                    ->label('Jenis')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        TransactionType::INCOME => 'Pemasukan',
                        TransactionType::EXPENSE => 'Pengeluaran',
                        TransactionType::TRANSFER => 'Transfer',
                        default => '-',
                    })
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        TransactionType::INCOME => 'success',
                        TransactionType::EXPENSE => 'danger',
                        TransactionType::TRANSFER => 'info',
                        default => 'gray',
                    })
                    ->size('sm'),

                TextColumn::make('account.name')
                    ->label('Rekening')
                    ->placeholder('-')
                    ->size('sm')
                    ->weight('medium'),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->placeholder('-')
                    ->size('sm'),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => self::formatRupiah($state))
                    ->alignEnd()
                    ->weight('bold')
                    ->size('sm')
                    ->color('gray'),

                TextColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        TransactionStatus::POSTED => 'Aktif',
                        TransactionStatus::VOID => 'Dibatalkan',
                        default => '-',
                    })
                    ->badge()
                    ->icon(fn ($state) => match ($state) {
                        TransactionStatus::POSTED => 'heroicon-m-check-circle',
                        TransactionStatus::VOID => 'heroicon-m-x-circle',
                        default => null,
                    })
                    ->color(fn ($state) => match ($state) {
                        TransactionStatus::POSTED => 'success',
                        TransactionStatus::VOID => 'danger',
                        default => 'gray',
                    })
                    ->size('sm'),
            ])
            ->defaultSort('transaction_date', 'desc')
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->striped();
    }

    private static function formatRupiah(mixed $amount): string
    {
        return 'Rp ' . rtrim(
            rtrim(number_format((float) $amount, 2, ',', '.'), '0'),
            ','
        );
    }
}