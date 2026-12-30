<?php

namespace App\Filament\Widgets;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Household;
use App\Models\Transaction;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinancialOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Household) {
            return [];
        }

        $now = now(config('app.timezone'));
        $startOfMonth = $now->copy()->startOfMonth();
        $endOfMonth = $now->copy()->endOfMonth();

        $startOfLastMonth = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $transactions = Transaction::query()
            ->where('household_id', $tenant->getKey())
            ->where('status', 'posted')
            ->whereBetween('transaction_date', [
                $startOfMonth->format('Y-m-d H:i:s'),
                $endOfMonth->format('Y-m-d H:i:s'),
            ]);

        $lastMonthTransactions = Transaction::query()
            ->where('household_id', $tenant->getKey())
            ->where('status', 'posted')
            ->whereBetween('transaction_date', [
                $startOfLastMonth->format('Y-m-d H:i:s'),
                $endOfLastMonth->format('Y-m-d H:i:s'),
            ]);

        // Pemasukan & Pengeluaran bulan ini
        $totalIncome = (float) (clone $transactions)->where('type', 'income')->sum('amount');
        $totalExpense = (float) (clone $transactions)->where('type', 'expense')->sum('amount');

        // Pemasukan & Pengeluaran bulan lalu (untuk perbandingan)
        $lastIncome = (float) (clone $lastMonthTransactions)->where('type', 'income')->sum('amount');
        $lastExpense = (float) (clone $lastMonthTransactions)->where('type', 'expense')->sum('amount');

        // Saldo seluruh rekening aktif
        $totalBalance = Account::query()
            ->where('household_id', $tenant->getKey())
            ->where('is_active', true)
            ->get()
            ->sum(fn (Account $account) => (float) $account->current_balance);

        // Budget bulan berjalan
        $budgets = Budget::query()
            ->where('household_id', $tenant->getKey())
            ->whereDate('period', $startOfMonth->toDateString())
            ->get();

        $totalBudget = (float) $budgets->sum('amount');
        $budgetCategoryIds = $budgets->pluck('category_id')->unique()->values();

        $budgetRealization = $budgetCategoryIds->isNotEmpty()
            ? (float) (clone $transactions)
                ->where('type', 'expense')
                ->whereIn('category_id', $budgetCategoryIds)
                ->sum('amount')
            : 0;

        $remainingBudget = $totalBudget - $budgetRealization;
        $budgetUsagePercent = $totalBudget > 0
            ? round(($budgetRealization / $totalBudget) * 100, 1)
            : 0;

        // Data mini-chart (sparkline) 7 hari terakhir
        $incomeTrend = $this->getDailyTrend($tenant->getKey(), 'income', 7);
        $expenseTrend = $this->getDailyTrend($tenant->getKey(), 'expense', 7);

        return [
            Stat::make('Total Pemasukan', self::formatRupiah($totalIncome))
                ->description($this->formatComparison($totalIncome, $lastIncome, 'bulan lalu'))
                ->descriptionIcon($totalIncome >= $lastIncome ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($incomeTrend)
                ->color('success'),

            Stat::make('Total Pengeluaran', self::formatRupiah($totalExpense))
                ->description($this->formatComparison($totalExpense, $lastExpense, 'bulan lalu'))
                ->descriptionIcon($totalExpense <= $lastExpense ? 'heroicon-m-arrow-trending-down' : 'heroicon-m-arrow-trending-up')
                ->chart($expenseTrend)
                ->color('danger'),

            Stat::make('Saldo Keseluruhan', self::formatRupiah($totalBalance))
                ->description('Total dari rekening aktif')
                ->descriptionIcon('heroicon-m-wallet')
                ->chart([
                    max(0, $totalBalance * 0.85),
                    max(0, $totalBalance * 0.90),
                    max(0, $totalBalance * 0.88),
                    max(0, $totalBalance * 0.95),
                    max(0, $totalBalance),
                ])
                ->color('primary'),

            Stat::make('Sisa Budget', self::formatRupiah($remainingBudget))
                ->description("Terpakai {$budgetUsagePercent}% dari " . self::formatRupiah($totalBudget))
                ->descriptionIcon('heroicon-m-chart-pie')
                ->chart([
                    0,
                    $budgetRealization * 0.4,
                    $budgetRealization * 0.7,
                    $budgetRealization,
                ])
                ->color($remainingBudget >= 0 ? 'success' : 'danger'),
        ];
    }

    private function getDailyTrend(int|string $householdId, string $type, int $days): array
    {
        $endDate = now(config('app.timezone'))->endOfDay();
        $startDate = now(config('app.timezone'))->subDays($days - 1)->startOfDay();

        $rows = Transaction::query()
            ->selectRaw('DATE(transaction_date) as date, SUM(amount) as total')
            ->where('household_id', $householdId)
            ->where('status', 'posted')
            ->where('type', $type)
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->groupByRaw('DATE(transaction_date)')
            ->pluck('total', 'date');

        $trend = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $startDate->copy()->addDays($i)->toDateString();
            $trend[] = (float) ($rows[$date] ?? 0);
        }

        return $trend;
    }

    private function formatComparison(float $current, float $previous, string $label): string
    {
        if ($previous <= 0) {
            return $current > 0 ? "Aktif {$label} ini" : 'Belum ada transaksi';
        }

        $diffPercent = round((($current - $previous) / $previous) * 100, 1);
        $prefix = $diffPercent >= 0 ? '+' : '';

        return "{$prefix}{$diffPercent}% dari {$label}";
    }

    private static function formatRupiah(mixed $amount): string
    {
        return 'Rp ' . rtrim(
            rtrim(number_format((float) $amount, 2, ',', '.'), '0'),
            ','
        );
    }
}