<?php

namespace App\Filament\Widgets;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Household;
use App\Models\Transaction;
use Filament\Facades\Filament;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class CashflowChart extends ChartWidget
{
    protected ?string $heading = 'Tren Cashflow';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    public ?string $filter = '6';

    public function getDescription(): ?string
    {
        return match ($this->filter) {
            '12' => 'Ringkasan arus kas pemasukan dan pengeluaran selama 12 bulan terakhir.',
            'year' => 'Ringkasan arus kas pemasukan dan pengeluaran sepanjang tahun ' . now(config('app.timezone'))->year . '.',
            default => 'Ringkasan arus kas pemasukan dan pengeluaran selama 6 bulan terakhir.',
        };
    }

    protected function getData(): array
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Household) {
            return [
                'datasets' => [],
                'labels' => [],
            ];
        }

        $now = now(config('app.timezone'));

        if ($this->filter === 'year') {
            $startDate = $now->copy()->startOfYear();
            $endDate = $now->copy()->endOfYear();
            $totalMonths = 12;
        } else {
            $totalMonths = (int) ($this->filter ?? 6);
            $startDate = $now->copy()
                ->startOfMonth()
                ->subMonths($totalMonths - 1);
            $endDate = $now->copy()->endOfMonth();
        }

        $transactions = Transaction::query()
            ->selectRaw('
                YEAR(transaction_date) as year,
                MONTH(transaction_date) as month,
                SUM(CASE WHEN type = ? THEN amount ELSE 0 END) as total_income,
                SUM(CASE WHEN type = ? THEN amount ELSE 0 END) as total_expense
            ', [
                TransactionType::INCOME->value,
                TransactionType::EXPENSE->value,
            ])
            ->where('household_id', $tenant->getKey())
            ->where('status', TransactionStatus::POSTED->value)
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->groupBy(
                DB::raw('YEAR(transaction_date)'),
                DB::raw('MONTH(transaction_date)')
            )
            ->get()
            ->keyBy(fn ($item) => $item->year . '-' . $item->month);

        $labels = [];
        $incomeData = [];
        $expenseData = [];

        for ($i = 0; $i < $totalMonths; $i++) {
            $month = $startDate->copy()->addMonths($i);
            $key = $month->year . '-' . $month->month;

            $labels[] = $month->translatedFormat('M Y');
            $incomeData[] = (float) ($transactions->get($key)?->total_income ?? 0);
            $expenseData[] = (float) ($transactions->get($key)?->total_expense ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan',
                    'data' => $incomeData,
                    'borderColor' => '#10B981', // Emerald 500
                    'fill' => true,
                    'tension' => 0.42,
                    'borderWidth' => 2.5,
                    'pointRadius' => 0,
                    'pointHitRadius' => 20,
                    'pointHoverRadius' => 6,
                    'pointHoverBackgroundColor' => '#10B981',
                    'pointHoverBorderColor' => '#FFFFFF',
                    'pointHoverBorderWidth' => 2.5,
                ],
                [
                    'label' => 'Pengeluaran',
                    'data' => $expenseData,
                    'borderColor' => '#F43F5E', // Rose 500
                    'fill' => true,
                    'tension' => 0.42,
                    'borderWidth' => 2.5,
                    'pointRadius' => 0,
                    'pointHitRadius' => 20,
                    'pointHoverRadius' => 6,
                    'pointHoverBackgroundColor' => '#F43F5E',
                    'pointHoverBorderColor' => '#FFFFFF',
                    'pointHoverBorderWidth' => 2.5,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getFilters(): ?array
    {
        return [
            '6' => '6 Bulan',
            '12' => '12 Bulan',
            'year' => 'Tahun Ini',
        ];
    }

    protected function getOptions(): array|RawJs|null
    {
        return RawJs::make(<<<'JS'
        {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            layout: {
                padding: {
                    top: 8,
                    left: 4,
                    right: 8,
                    bottom: 0,
                },
            },
            elements: {
                line: {
                    backgroundColor: (context) => {
                        const chart = context.chart;
                        const { ctx, chartArea } = chart;
                        if (!chartArea) {
                            return null;
                        }
                        const isIncome = context.datasetIndex === 0;
                        const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                        if (isIncome) {
                            gradient.addColorStop(0, 'rgba(16, 185, 129, 0.24)');
                            gradient.addColorStop(1, 'rgba(16, 185, 129, 0.00)');
                        } else {
                            gradient.addColorStop(0, 'rgba(244, 63, 94, 0.20)');
                            gradient.addColorStop(1, 'rgba(244, 63, 94, 0.00)');
                        }
                        return gradient;
                    },
                },
            },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'circle',
                        padding: 20,
                        boxWidth: 8,
                        boxHeight: 8,
                        font: {
                            size: 12,
                            weight: '500',
                        },
                    },
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: 'rgba(17, 24, 39, 0.95)',
                    titleColor: '#F9FAFB',
                    bodyColor: '#E5E7EB',
                    footerColor: '#34D399',
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1,
                    padding: 14,
                    cornerRadius: 10,
                    boxPadding: 6,
                    usePointStyle: true,
                    titleFont: {
                        size: 12,
                        weight: '600',
                    },
                    bodyFont: {
                        size: 12,
                    },
                    footerFont: {
                        size: 12,
                        weight: '600',
                    },
                    footerMarginTop: 8,
                    callbacks: {
                        label: (context) => {
                            const value = context.parsed.y ?? 0;
                            return ' ' + context.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(value);
                        },
                        footer: (items) => {
                            if (items.length < 2) return '';
                            const income = items.find((i) => i.datasetIndex === 0)?.parsed.y ?? 0;
                            const expense = items.find((i) => i.datasetIndex === 1)?.parsed.y ?? 0;
                            const diff = income - expense;
                            const prefix = diff >= 0 ? 'Surplus: +Rp ' : 'Defisit: -Rp ';
                            return prefix + new Intl.NumberFormat('id-ID').format(Math.abs(diff));
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: {
                        display: false,
                    },
                    ticks: {
                        color: '#9CA3AF',
                        padding: 8,
                        font: {
                            size: 11,
                            weight: '500',
                        },
                    },
                    border: {
                        display: false,
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(156, 163, 175, 0.18)',
                        tickLength: 0,
                    },
                    border: {
                        display: false,
                        dash: [4, 4],
                    },
                    ticks: {
                        color: '#9CA3AF',
                        padding: 12,
                        maxTicksLimit: 6,
                        font: {
                            size: 11,
                        },
                        callback: (value) => {
                            return 'Rp ' + new Intl.NumberFormat('id-ID', {
                                notation: 'compact',
                                maximumFractionDigits: 1,
                            }).format(value);
                        },
                    },
                },
            },
        }
        JS);
    }
}