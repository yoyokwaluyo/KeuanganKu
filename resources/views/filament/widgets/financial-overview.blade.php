<x-filament-widgets::widget>
    <style>
        .mc-fo-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }

        @media (min-width: 640px) {
            .mc-fo-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1024px) {
            .mc-fo-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        .mc-fo-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-radius: 14px;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            padding: 18px 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .dark .mc-fo-card {
            border-color: rgba(255, 255, 255, 0.1);
            background: #18181b;
        }

        .mc-fo-card:hover {
            box-shadow: 0 6px 18px -6px rgba(0, 0, 0, 0.08);
        }

        .mc-fo-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .mc-fo-label {
            font-size: 13px;
            font-weight: 500;
            color: #6b7280;
        }

        .dark .mc-fo-label {
            color: #a1a1aa;
        }

        .mc-fo-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .mc-fo-value {
            margin-top: 12px;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #111827;
            line-height: 1.2;
        }

        .dark .mc-fo-value {
            color: #f4f4f5;
        }

        .mc-fo-footer {
            margin-top: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 12px;
            color: #6b7280;
        }

        .dark .mc-fo-footer {
            color: #a1a1aa;
        }

        .mc-fo-pill {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .mc-fo-progress-track {
            width: 100%;
            height: 6px;
            border-radius: 9999px;
            background: #f3f4f6;
            overflow: hidden;
            margin-top: 12px;
        }

        .dark .mc-fo-progress-track {
            background: rgba(255, 255, 255, 0.1);
        }

        .mc-fo-progress-bar {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.3s ease;
        }
    </style>

    <div class="mc-fo-grid">

        {{-- 1. Total Pemasukan --}}
        <div class="mc-fo-card">
            <div class="mc-fo-top">
                <span class="mc-fo-label">Total Pemasukan</span>
                <div class="mc-fo-icon" style="background: rgba(16, 185, 129, 0.14); color: #10b981;">
                    <x-filament::icon icon="heroicon-m-arrow-down-left" style="width: 18px; height: 18px;" />
                </div>
            </div>

            <div class="mc-fo-value">{{ $formatRupiah($totalIncome) }}</div>

            <div class="mc-fo-footer">
                <span>{{ $currentMonthLabel }}</span>
                <span
                    class="mc-fo-pill"
                    style="
                        background: {{ $incomeComparison['hasDiff'] ? ($incomeComparison['isGood'] ? 'rgba(16,185,129,0.14)' : 'rgba(244,63,94,0.14)') : 'rgba(156,163,175,0.16)' }};
                        color: {{ $incomeComparison['hasDiff'] ? ($incomeComparison['isGood'] ? '#059669' : '#e11d48') : '#6b7280' }};
                    "
                >
                    {{ $incomeComparison['text'] }}
                </span>
            </div>
        </div>

        {{-- 2. Total Pengeluaran --}}
        <div class="mc-fo-card">
            <div class="mc-fo-top">
                <span class="mc-fo-label">Total Pengeluaran</span>
                <div class="mc-fo-icon" style="background: rgba(244, 63, 94, 0.14); color: #f43f5e;">
                    <x-filament::icon icon="heroicon-m-arrow-up-right" style="width: 18px; height: 18px;" />
                </div>
            </div>

            <div class="mc-fo-value">{{ $formatRupiah($totalExpense) }}</div>

            <div class="mc-fo-footer">
                <span>{{ $currentMonthLabel }}</span>
                <span
                    class="mc-fo-pill"
                    style="
                        background: {{ $expenseComparison['hasDiff'] ? ($expenseComparison['isGood'] ? 'rgba(16,185,129,0.14)' : 'rgba(244,63,94,0.14)') : 'rgba(156,163,175,0.16)' }};
                        color: {{ $expenseComparison['hasDiff'] ? ($expenseComparison['isGood'] ? '#059669' : '#e11d48') : '#6b7280' }};
                    "
                >
                    {{ $expenseComparison['text'] }}
                </span>
            </div>
        </div>

        {{-- 3. Saldo Keseluruhan --}}
        <div class="mc-fo-card">
            <div class="mc-fo-top">
                <span class="mc-fo-label">Saldo Keseluruhan</span>
                <div class="mc-fo-icon" style="background: rgba(245, 158, 11, 0.16); color: #d97706;">
                    <x-filament::icon icon="heroicon-o-wallet" style="width: 18px; height: 18px;" />
                </div>
            </div>

            <div class="mc-fo-value">{{ $formatRupiah($totalBalance) }}</div>

            <div class="mc-fo-footer">
                <span>{{ $activeAccountCount }} rekening aktif</span>
                <span class="mc-fo-pill" style="background: rgba(245, 158, 11, 0.14); color: #d97706;">
                    Aktif
                </span>
            </div>
        </div>

        {{-- 4. Sisa Budget --}}
        @php
            $isOverBudget = $remainingBudget < 0;
            $barColor = $isOverBudget ? '#f43f5e' : ($budgetUsagePercent >= 80 ? '#f59e0b' : '#10b981');
            $iconBg = $isOverBudget ? 'rgba(244, 63, 94, 0.14)' : 'rgba(59, 130, 246, 0.14)';
            $iconColor = $isOverBudget ? '#f43f5e' : '#3b82f6';
        @endphp

        <div class="mc-fo-card">
            <div class="mc-fo-top">
                <span class="mc-fo-label">Sisa Budget</span>
                <div class="mc-fo-icon" style="background: {{ $iconBg }}; color: {{ $iconColor }};">
                    <x-filament::icon icon="heroicon-o-chart-pie" style="width: 18px; height: 18px;" />
                </div>
            </div>

            <div class="mc-fo-value" style="{{ $isOverBudget ? 'color: #f43f5e;' : '' }}">
                {{ $formatRupiah($remainingBudget) }}
            </div>

            <div class="mc-fo-progress-track">
                <div class="mc-fo-progress-bar" style="width: {{ $budgetUsagePercent }}%; background: {{ $barColor }};"></div>
            </div>

            <div class="mc-fo-footer" style="margin-top: 8px;">
                <span>{{ $formatRupiah($budgetRealization) }} / {{ $formatRupiah($totalBudget) }}</span>
                <span style="font-weight: 600; color: {{ $barColor }};">{{ $budgetUsagePercent }}%</span>
            </div>
        </div>

    </div>
</x-filament-widgets::widget>