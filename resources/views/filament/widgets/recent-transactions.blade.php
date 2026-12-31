@php
    use App\Enums\TransactionType;
@endphp

<x-filament-widgets::widget>
    <style>
        .mc-rt-card {
            border-radius: 14px;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .dark .mc-rt-card {
            border-color: rgba(255, 255, 255, 0.1);
            background: #18181b;
        }

        .mc-rt-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            border-bottom: 1px solid #f3f4f6;
        }

        .dark .mc-rt-header {
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }

        .mc-rt-title {
            margin: 0;
            font-size: 15px;
            font-weight: 600;
            color: #111827;
        }

        .dark .mc-rt-title {
            color: #f4f4f5;
        }

        .mc-rt-subtitle {
            margin: 2px 0 0 0;
            font-size: 12px;
            color: #6b7280;
        }

        .dark .mc-rt-subtitle {
            color: #a1a1aa;
        }

        .mc-rt-link {
            font-size: 12px;
            font-weight: 600;
            color: #d97706;
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 8px;
            background: #fffbeb;
            transition: opacity 0.15s ease;
        }

        .dark .mc-rt-link {
            color: #fbbf24;
            background: rgba(245, 158, 11, 0.12);
        }

        .mc-rt-link:hover {
            opacity: 0.85;
        }

        .mc-rt-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 14px 20px;
            border-bottom: 1px solid #f3f4f6;
            transition: background-color 0.15s ease;
        }

        .dark .mc-rt-item {
            border-bottom-color: rgba(255, 255, 255, 0.06);
        }

        .mc-rt-item:last-child {
            border-bottom: none;
        }

        .mc-rt-item:hover {
            background: #f9fafb;
        }

        .dark .mc-rt-item:hover {
            background: rgba(255, 255, 255, 0.03);
        }

        .mc-rt-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .mc-rt-icon {
            width: 40px;
            height: 40px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .mc-rt-name {
            font-size: 14px;
            font-weight: 600;
            color: #111827;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dark .mc-rt-name {
            color: #f4f4f5;
        }

        .mc-rt-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            margin-top: 3px;
            font-size: 12px;
            color: #6b7280;
        }

        .dark .mc-rt-meta {
            color: #a1a1aa;
        }

        .mc-rt-amount {
            font-size: 14px;
            font-weight: 700;
            white-space: nowrap;
            text-align: right;
        }

        .mc-rt-empty {
            padding: 36px 20px;
            text-align: center;
            font-size: 13px;
            color: #6b7280;
        }

        .dark .mc-rt-empty {
            color: #a1a1aa;
        }
    </style>

    <div class="mc-rt-card">
        {{-- Header --}}
        <div class="mc-rt-header">
            <div>
                <h3 class="mc-rt-title">Aktivitas Transaksi Terbaru</h3>
                <p class="mc-rt-subtitle">5 transaksi aktif terakhir yang tercatat</p>
            </div>

            @if (class_exists(\App\Filament\Resources\Transactions\TransactionResource::class))
                <a
                    href="{{ \App\Filament\Resources\Transactions\TransactionResource::getUrl('index') }}"
                    class="mc-rt-link"
                >
                    Lihat Semua
                </a>
            @endif
        </div>

        {{-- List --}}
        <div>
            @forelse ($transactions as $item)
                @php
                    $type = $item->type;

                    $icon = match ($type) {
                        TransactionType::INCOME => 'heroicon-m-arrow-down-left',
                        TransactionType::EXPENSE => 'heroicon-m-arrow-up-right',
                        TransactionType::TRANSFER => 'heroicon-m-arrows-right-left',
                        default => 'heroicon-m-banknotes',
                    };

                    $iconBg = match ($type) {
                        TransactionType::INCOME => 'rgba(16, 185, 129, 0.14)',
                        TransactionType::EXPENSE => 'rgba(244, 63, 94, 0.14)',
                        TransactionType::TRANSFER => 'rgba(59, 130, 246, 0.14)',
                        default => 'rgba(156, 163, 175, 0.14)',
                    };

                    $color = match ($type) {
                        TransactionType::INCOME => '#10b981',
                        TransactionType::EXPENSE => '#f43f5e',
                        TransactionType::TRANSFER => '#3b82f6',
                        default => '#6b7280',
                    };

                    $prefix = match ($type) {
                        TransactionType::INCOME => '+ ',
                        TransactionType::EXPENSE => '- ',
                        default => '',
                    };

                    $title = $item->category?->name
                        ?? ($type === TransactionType::TRANSFER ? 'Transfer Rekening' : 'Transaksi');

                    $accountText = $type === TransactionType::TRANSFER
                        ? ($item->account?->name ?? '-') . ' → ' . ($item->toAccount?->name ?? '-')
                        : ($item->account?->name ?? '-');
                @endphp

                <div class="mc-rt-item">
                    <div class="mc-rt-left">
                        <div class="mc-rt-icon" style="background: {{ $iconBg }}; color: {{ $color }};">
                            <x-filament::icon :icon="$icon" style="width: 20px; height: 20px;" />
                        </div>

                        <div style="min-width: 0;">
                            <div class="mc-rt-name">
                                {{ $title }}
                                @if (filled($item->description))
                                    <span style="font-weight: 400; color: #9ca3af;">— {{ $item->description }}</span>
                                @endif
                            </div>

                            <div class="mc-rt-meta">
                                <span>{{ $accountText }}</span>
                                <span>•</span>
                                <span>{{ $item->transaction_date?->translatedFormat('d M Y, H:i') ?? '-' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mc-rt-amount" style="color: {{ $color }};">
                        {{ $prefix }}{{ $formatRupiah($item->amount) }}
                    </div>
                </div>
            @empty
                <div class="mc-rt-empty">
                    Belum ada transaksi aktif yang tercatat.
                </div>
            @endforelse
        </div>
    </div>
</x-filament-widgets::widget>