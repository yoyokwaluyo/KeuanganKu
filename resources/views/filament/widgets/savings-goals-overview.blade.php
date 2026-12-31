<x-filament-widgets::widget>
    <style>
        .mc-sg-card {
            border-radius: 14px;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .dark .mc-sg-card {
            border-color: rgba(255, 255, 255, 0.1);
            background: #18181b;
        }

        .mc-sg-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 20px;
            border-bottom: 1px solid #f3f4f6;
        }

        .dark .mc-sg-header {
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }

        .mc-sg-title {
            margin: 0;
            font-size: 15px;
            font-weight: 600;
            color: #111827;
        }

        .dark .mc-sg-title {
            color: #f4f4f5;
        }

        .mc-sg-subtitle {
            margin: 2px 0 0 0;
            font-size: 12px;
            color: #6b7280;
        }

        .dark .mc-sg-subtitle {
            color: #a1a1aa;
        }

        .mc-sg-link {
            font-size: 12px;
            font-weight: 600;
            color: #d97706;
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 8px;
            background: #fffbeb;
            transition: opacity 0.15s ease;
        }

        .dark .mc-sg-link {
            color: #fbbf24;
            background: rgba(245, 158, 11, 0.12);
        }

        .mc-sg-link:hover {
            opacity: 0.85;
        }

        .mc-sg-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 14px;
            padding: 16px 20px;
        }

        @media (min-width: 768px) {
            .mc-sg-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1280px) {
            .mc-sg-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        .mc-sg-item {
            border: 1px solid #f3f4f6;
            border-radius: 12px;
            padding: 16px;
            background: #f9fafb;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .dark .mc-sg-item {
            border-color: rgba(255, 255, 255, 0.08);
            background: rgba(255, 255, 255, 0.03);
        }

        .mc-sg-item-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }

        .mc-sg-name {
            font-size: 14px;
            font-weight: 600;
            color: #111827;
        }

        .dark .mc-sg-name {
            color: #f4f4f5;
        }

        .mc-sg-date {
            font-size: 11px;
            color: #6b7280;
            margin-top: 2px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .dark .mc-sg-date {
            color: #a1a1aa;
        }

        .mc-sg-badge {
            font-size: 11px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 9999px;
            white-space: nowrap;
        }

        .mc-sg-amounts {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            font-size: 12px;
        }

        .mc-sg-collected {
            font-size: 15px;
            font-weight: 700;
            color: #111827;
        }

        .dark .mc-sg-collected {
            color: #f4f4f5;
        }

        .mc-sg-target {
            color: #6b7280;
        }

        .dark .mc-sg-target {
            color: #a1a1aa;
        }

        .mc-sg-track {
            width: 100%;
            height: 7px;
            border-radius: 9999px;
            background: #e5e7eb;
            overflow: hidden;
        }

        .dark .mc-sg-track {
            background: rgba(255, 255, 255, 0.1);
        }

        .mc-sg-bar {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.3s ease;
        }

        .mc-sg-remaining {
            font-size: 11px;
            color: #6b7280;
            display: flex;
            justify-content: space-between;
        }

        .dark .mc-sg-remaining {
            color: #a1a1aa;
        }

        .mc-sg-empty {
            padding: 36px 20px;
            text-align: center;
            font-size: 13px;
            color: #6b7280;
        }

        .dark .mc-sg-empty {
            color: #a1a1aa;
        }
    </style>

    <div class="mc-sg-card">
        {{-- Header --}}
        <div class="mc-sg-header">
            <div>
                <h3 class="mc-sg-title">Target Tabungan</h3>
                <p class="mc-sg-subtitle">
                    Terkumpul {{ $formatRupiah($totalCollected) }} dari total target {{ $formatRupiah($totalTarget) }}
                </p>
            </div>

            @if (class_exists(\App\Filament\Resources\SavingsGoals\SavingsGoalResource::class))
                <a
                    href="{{ \App\Filament\Resources\SavingsGoals\SavingsGoalResource::getUrl('index') }}"
                    class="mc-sg-link"
                >
                    Kelola Target
                </a>
            @endif
        </div>

        {{-- Grid --}}
        @if ($goals->isNotEmpty())
            <div class="mc-sg-grid">
                @foreach ($goals as $goal)
                    @php
                        $color = match (true) {
                            $goal->progress >= 100 => '#10b981',
                            $goal->progress >= 75 => '#3b82f6',
                            $goal->progress >= 40 => '#f59e0b',
                            default => '#6b7280',
                        };

                        $bg = match (true) {
                            $goal->progress >= 100 => 'rgba(16, 185, 129, 0.14)',
                            $goal->progress >= 75 => 'rgba(59, 130, 246, 0.14)',
                            $goal->progress >= 40 => 'rgba(245, 158, 11, 0.14)',
                            default => 'rgba(107, 114, 128, 0.14)',
                        };
                    @endphp

                    <div class="mc-sg-item">
                        <div class="mc-sg-item-top">
                            <div>
                                <div class="mc-sg-name">{{ $goal->name }}</div>
                                <div class="mc-sg-date">
                                    <x-filament::icon icon="heroicon-o-calendar" style="width: 12px; height: 12px;" />
                                    {{ $goal->targetDate }}
                                </div>
                            </div>

                            <span class="mc-sg-badge" style="background: {{ $bg }}; color: {{ $color }};">
                                {{ number_format($goal->progress, 1, ',', '.') }}%
                            </span>
                        </div>

                        <div class="mc-sg-amounts">
                            <span class="mc-sg-collected">{{ $formatRupiah($goal->collected) }}</span>
                            <span class="mc-sg-target">dari {{ $formatRupiah($goal->target) }}</span>
                        </div>

                        <div class="mc-sg-track">
                            <div class="mc-sg-bar" style="width: {{ $goal->barWidth }}%; background: {{ $color }};"></div>
                        </div>

                        <div class="mc-sg-remaining">
                            <span>
                                @if ($goal->remaining > 0)
                                    Kurang {{ $formatRupiah($goal->remaining) }}
                                @else
                                    Target tercapai
                                @endif
                            </span>
                            <span style="font-weight: 600; color: {{ $color }};">
                                {{ $goal->progress >= 100 ? 'Selesai' : 'Berjalan' }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="mc-sg-empty">
                Belum ada target tabungan yang dibuat.
            </div>
        @endif
    </div>
</x-filament-widgets::widget>