<?php

namespace App\Filament\Widgets;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Household;
use App\Models\Transaction;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class FinancialOverview extends Widget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.financial-overview';

    protected function getViewData(): array
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Household) {
            return [
                'cards' => [],
                'budgetUsagePercent' => 0,
                'totalBudget' => 0,
                'budgetRealization' => 0,
                'formatRupiah' => fn ($amount) => self::formatRupiah($amount),
            ];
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

        // Pemasukan & Pengeluaran bulan lalu
        $lastIncome = (float) (clone $lastMonthTransactions)->where('type', 'income')->sum('amount');
        $lastExpense = (float) (clone $lastMonthTransactions)->where('type', 'expense')->sum('amount');

        // Saldo seluruh rekening aktif
        $activeAccounts = Account::query()
            ->where('household_id', $tenant->getKey())
            ->where('is_active', true)
            ->get();

        $totalBalance = $activeAccounts->sum(fn (Account $account) => (float) $account->current_balance);
        $activeAccountCount = $activeAccounts->count();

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
            ? min(100, round(($budgetRealization / $totalBudget) * 100, 1))
            : 0;

        return [
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'totalBalance' => $totalBalance,
            'activeAccountCount' => $activeAccountCount,
            'remainingBudget' => $remainingBudget,
            'totalBudget' => $totalBudget,
            'budgetRealization' => $budgetRealization,
            'budgetUsagePercent' => $budgetUsagePercent,
            'incomeComparison' => $this->getComparison($totalIncome, $lastIncome, true),
            'expenseComparison' => $this->getComparison($totalExpense, $lastExpense, false),
            'currentMonthLabel' => $now->translatedFormat('M Y'),
            'formatRupiah' => fn ($amount) => self::formatRupiah($amount),
        ];
    }

    private function getComparison(float $current, float $previous, bool $higherIsGood): array
    {
        if ($previous <= 0) {
            return [
                'text' => $current > 0 ? 'Baru bulan ini' : 'Belum ada data',
                'isGood' => true,
                'hasDiff' => false,
            ];
        }

        $diffPercent = round((($current - $previous) / $previous) * 100, 1);
        $prefix = $diffPercent >= 0 ? '+' : '';
        $isGood = $higherIsGood ? $diffPercent >= 0 : $diffPercent <= 0;

        return [
            'text' => "{$prefix}{$diffPercent}%",
            'isGood' => $isGood,
            'hasDiff' => true,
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