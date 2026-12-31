<?php

namespace App\Filament\Widgets;

use App\Models\Household;
use App\Models\SavingsGoal;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

class SavingsGoalsOverview extends Widget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.savings-goals-overview';

    protected function getViewData(): array
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Household) {
            return [
                'goals' => collect(),
                'totalCollected' => 0,
                'totalTarget' => 0,
                'formatRupiah' => fn ($amount) => self::formatRupiah($amount),
            ];
        }

        $goals = SavingsGoal::query()
            ->withSum([
                'contributions as total_contributions' => fn (Builder $query) =>
                    $query->where('type', 'contribution'),
            ], 'amount')
            ->withSum([
                'contributions as total_withdrawals' => fn (Builder $query) =>
                    $query->where('type', 'withdrawal'),
            ], 'amount')
            ->where('household_id', $tenant->getKey())
            ->orderBy('target_date')
            ->get()
            ->map(function (SavingsGoal $goal) {
                $target = (float) $goal->target_amount;
                $collected = (float) ($goal->total_contributions ?? 0) - (float) ($goal->total_withdrawals ?? 0);
                $remaining = max(0, $target - $collected);
                $progress = $target > 0 ? round(($collected / $target) * 100, 1) : 0;

                return (object) [
                    'name' => $goal->name,
                    'target' => $target,
                    'collected' => $collected,
                    'remaining' => $remaining,
                    'progress' => $progress,
                    'barWidth' => min(100, max(0, $progress)),
                    'targetDate' => $goal->target_date?->translatedFormat('d M Y') ?? 'Tanpa tenggat',
                ];
            });

        return [
            'goals' => $goals,
            'totalCollected' => (float) $goals->sum('collected'),
            'totalTarget' => (float) $goals->sum('target'),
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

    public static function canView(): bool
    {
        return true;
    }
}