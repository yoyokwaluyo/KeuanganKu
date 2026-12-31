<x-filament-widgets::widget>
    <style>
        .mc-bo-card {
            border-radius: 14px;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            display: flex;
            flex-direction: column;
        }

        .dark .mc-bo-card {
            border-color: rgba(255, 255, 255, 0.1);
            background: #18181b;
        }

        .mc-bo-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 20px;
            border-bottom: 1px solid #f3f4f6;
        }

        .dark .mc-bo-header {
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }

        .mc-bo-title {
            margin: 0;
            font-size: 15px;
            font-weight: 600;
            color: #111827;
        }

        .dark .mc-bo-title {
            color: #f4f4f5;
        }

        .mc-bo-subtitle {
            margin: 2px 0 0 0;
            font-size: 12px;
            color: #6b7280;
        }

        .dark .mc-bo-subtitle {
            color: #a1a1aa;
        }

        .mc-bo-select {
            font-size: 12px;
            font-weight: 500;
            color: #374151;
            background: #f9fafb;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 5px 10px;
            cursor: pointer;
            outline: none;
        }

        .dark .mc-bo-select {
            color: #e4e4e7;
            background: #27272a;
            border-color: rgba(255, 255, 255, 0.15);
        }

        .mc-bo-summary-bar {
            padding: 12px 20px;
            background: #f9fafb;
            border-bottom: 1px solid #f3f4f6;
        }

        .dark .mc-bo-summary-bar {
            background: rgba(255, 255, 255, 0.03);
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }

        /* Scroll internal agar tinggi kartu sejajar dengan Ringkasan Rekening */
        .mc-bo-body {
            padding: 16px 20px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            max-height: 290px;
            overflow-y: auto;
        }

        .mc-bo-item-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 5px;
        }

        .mc-bo-cat {
            font-size: 13px;
            font-weight: 600;
            color: #111827;
        }

        .dark .mc-bo-cat {
            color: #f4f4f5;
        }

        .mc-bo-badge {
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 9999px;
            white-space: nowrap;
        }

        .mc-bo-track {
            width: 100%;
            height: 6px;
            border-radius: 9999px;
            background: #f3f4f6;
            overflow: hidden;
        }

        .dark .mc-bo-track {
            background: rgba(255, 255, 255, 0.1);
        }

        .mc-bo-bar {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.3s ease;
        }

        .mc-bo-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 5px;
            font-size: 11px;
            color: #6b7280;
        }

        .dark .mc-bo-meta {
            color: #a1a1aa;
        }

        .mc-bo-empty {
            padding: 36px 20px;
            text-align: center;
            font-size: 13px;
            color: #6b7280;
        }

        .dark .mc-bo-empty {
            color: #a1a1aa;
        }
    </style>

    <div class="mc-bo-card">
        {{-- Header + Filter Bulan --}}
        <div class="mc-bo-header">
            <div>
                <h3 class="mc-bo-title">Realisasi Budget</h3>
                <p class="mc-bo-subtitle">{{ $items->count() }} kategori budget</p>
            </div>

            <select wire:model.live="selectedMonth" class="mc-bo-select">
                @foreach ($monthOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        {{-- Ringkasan Total Bulan Terpilih --}}
        @if ($items->isNotEmpty())
            @php
                $totalColor = $totalUsage >= 100 ? '#f43f5e' : ($totalUsage >= 80 ? '#f59e0b' : '#10b981');
                $totalBarWidth = min(100, max(0, $totalUsage));
            @endphp
            <div class="mc-bo-summary-bar">
                <div class="mc-bo-meta" style="margin-top: 0; margin-bottom: 6px;">
                    <span>Total: <strong style="color: inherit;">{{ $formatRupiah($totalRealization) }}</strong> / {{ $formatRupiah($totalBudget) }}</span>
                    <span style="font-weight: 700; color: {{ $totalColor }};">{{ number_format($totalUsage, 1, ',', '.') }}%</span>
                </div>
                <div class="mc-bo-track">
                    <div class="mc-bo-bar" style="width: {{ $totalBarWidth }}%; background: {{ $totalColor }};"></div>
                </div>
            </div>
        @endif

        {{-- Body (Scrollable) --}}
        <div class="mc-bo-body">
            @forelse ($items as $item)
                @php
                    $isDanger = $item->usage >= 100;
                    $isWarning = ! $isDanger && $item->usage >= 80;

                    $color = $isDanger ? '#f43f5e' : ($isWarning ? '#f59e0b' : '#10b981');
                    $bg = $isDanger
                        ? 'rgba(244, 63, 94, 0.14)'
                        : ($isWarning ? 'rgba(245, 158, 11, 0.14)' : 'rgba(16, 185, 129, 0.14)');
                @endphp

                <div>
                    <div class="mc-bo-item-top">
                        <span class="mc-bo-cat">{{ $item->categoryName }}</span>
                        <span class="mc-bo-badge" style="background: {{ $bg }}; color: {{ $color }};">
                            {{ number_format($item->usage, 1, ',', '.') }}%
                        </span>
                    </div>

                    <div class="mc-bo-track">
                        <div class="mc-bo-bar" style="width: {{ $item->barWidth }}%; background: {{ $color }};"></div>
                    </div>

                    <div class="mc-bo-meta">
                        <span>{{ $formatRupiah($item->realization) }} / {{ $formatRupiah($item->budget) }}</span>
                        <span style="font-weight: 600; color: {{ $item->remaining >= 0 ? $color : '#f43f5e' }};">
                            @if ($item->remaining >= 0)
                                Sisa {{ $formatRupiah($item->remaining) }}
                            @else
                                Lebih {{ $formatRupiah(abs($item->remaining)) }}
                            @endif
                        </span>
                    </div>
                </div>
            @empty
                <div class="mc-bo-empty">
                    Belum ada budget yang diatur untuk bulan ini.
                </div>
            @endforelse
        </div>
    </div>
</x-filament-widgets::widget>