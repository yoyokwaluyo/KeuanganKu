<?php

namespace App\Filament\Widgets;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Household;
use App\Models\Transaction;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class RecentTransactions extends Widget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.recent-transactions';

    protected function getViewData(): array
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Household) {
            return [
                'transactions' => collect(),
                'formatRupiah' => fn ($amount) => self::formatRupiah($amount),
            ];
        }

        $transactions = Transaction::query()
            ->with(['account', 'toAccount', 'category'])
            ->where('household_id', $tenant->getKey())
            ->where('status', TransactionStatus::POSTED)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return [
            'transactions' => $transactions,
            'formatRupiah' => fn ($amount) => self::formatRupiah($amount),
        ];
    }

    private static function formatRupiah(mixed $amount): string
    {
        return 'Rp ' . rtrim(
            rtrim(number_format((float) $amount, 2, ',', '.'), '0'),
            ','
        );
    }
}