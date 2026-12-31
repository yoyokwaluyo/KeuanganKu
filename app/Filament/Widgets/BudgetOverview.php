<?php

namespace App\Filament\Widgets;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Household;
use App\Models\Transaction;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class BudgetOverview extends Widget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 1;

    protected string $view = 'filament.widgets.budget-overview';

    // Default bulan berjalan dalam format Y-m
    public ?string $selectedMonth = null;

    public function mount(): void
    {
        $this->selectedMonth = now(config('app.timezone'))->format('Y-m');
    }

    protected function getViewData(): array
    {
        $tenant = Filament::getTenant();
        $timezone = config('app.timezone');
        $now = now($timezone);

        $currentMonth = $this->selectedMonth
            ? Carbon::createFromFormat('Y-m', $this->selectedMonth, $timezone)->startOfMonth()
            : $now->copy()->startOfMonth();

        // Daftar pilihan bulan (6 bulan lalu s/d 3 bulan ke depan)
        $monthOptions = [];
        for ($i = -6; $i <= 3; $i++) {
            $date = $now->copy()->startOfMonth()->addMonths($i);
            $monthOptions[$date->format('Y-m')] = $date->translatedFormat('F Y');
        }

        if (! $tenant instanceof Household) {
            return [
                'items' => collect(),
                'totalBudget' => 0,
                'totalRealization' => 0,
                'totalUsage' => 0,
                'monthOptions' => $monthOptions,
                'formatRupiah' => fn ($amount) => self::formatRupiah($amount),
            ];
        }

        $startOfMonth = $currentMonth->copy()->startOfMonth();
        $endOfMonth = $currentMonth->copy()->endOfMonth();

        $budgets = Budget::query()
            ->with('category')
            ->where('household_id', $tenant->getKey())
            ->whereDate('period', $startOfMonth->toDateString())
            ->orderBy('category_id')
            ->get();

        // 1 query agregasi untuk semua kategori (mencegah N+1)
        $realizations = Transaction::query()
            ->selectRaw('category_id, SUM(amount) as total')
            ->where('household_id', $tenant->getKey())
            ->where('type', TransactionType::EXPENSE->value)
            ->where('status', TransactionStatus::POSTED->value)
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->whereIn('category_id', $budgets->pluck('category_id')->filter()->unique())
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $items = $budgets->map(function (Budget $budget) use ($realizations) {
            $budgetAmount = (float) $budget->amount;
            $realization = (float) ($realizations[$budget->category_id] ?? 0);
            $remaining = $budgetAmount - $realization;
            $usage = $budgetAmount > 0 ? round(($realization / $budgetAmount) * 100, 1) : 0;

            return (object) [
                'categoryName' => $budget->category?->name ?? 'Tanpa Kategori',
                'budget' => $budgetAmount,
                'realization' => $realization,
                'remaining' => $remaining,
                'usage' => $usage,
                'barWidth' => min(100, max(0, $usage)),
            ];
        });

        $totalBudget = (float) $items->sum('budget');
        $totalRealization = (float) $items->sum('realization');
        $totalUsage = $totalBudget > 0 ? round(($totalRealization / $totalBudget) * 100, 1) : 0;

        return [
            'items' => $items,
            'totalBudget' => $totalBudget,
            'totalRealization' => $totalRealization,
            'totalUsage' => $totalUsage,
            'monthOptions' => $monthOptions,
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