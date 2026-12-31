<style>
    .mc-type-detail {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .mc-type-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 16px;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        background: #f9fafb;
    }

    .dark .mc-type-summary {
        border-color: rgba(255, 255, 255, 0.1);
        background: rgba(255, 255, 255, 0.04);
    }

    .mc-type-list {
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        overflow: hidden;
    }

    .dark .mc-type-list {
        border-color: rgba(255, 255, 255, 0.1);
    }

    .mc-type-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 16px;
        border-bottom: 1px solid #f3f4f6;
        background: #ffffff;
    }

    .dark .mc-type-item {
        border-bottom-color: rgba(255, 255, 255, 0.08);
        background: #18181b;
    }

    .mc-type-item:last-child {
        border-bottom: none;
    }

    .mc-type-muted {
        font-size: 12px;
        color: #6b7280;
    }

    .dark .mc-type-muted {
        color: #a1a1aa;
    }

    .mc-type-name {
        font-size: 14px;
        font-weight: 600;
        color: #111827;
    }

    .dark .mc-type-name {
        color: #f4f4f5;
    }

    .mc-type-balance {
        font-size: 14px;
        font-weight: 700;
        color: #111827;
    }

    .dark .mc-type-balance {
        color: #f4f4f5;
    }
</style>

<div class="mc-type-detail">
    <div class="mc-type-summary">
        <div>
            <div class="mc-type-muted">Total Saldo ({{ $accounts->count() }} rekening)</div>
            <div class="mc-type-name" style="font-size: 18px; margin-top: 2px;">
                {{ $formatRupiah($totalBalance) }}
            </div>
        </div>
        <x-filament::badge color="primary">
            {{ $typeLabel }}
        </x-filament::badge>
    </div>

    <div class="mc-type-list">
        @forelse ($accounts as $account)
            <div class="mc-type-item">
                <div>
                    <div class="mc-type-name">{{ $account->name }}</div>
                    @if (filled($account->description ?? null))
                        <div class="mc-type-muted">{{ $account->description }}</div>
                    @endif
                </div>
                <div class="mc-type-balance">
                    {{ $formatRupiah($account->current_balance) }}
                </div>
            </div>
        @empty
            <div class="mc-type-item" style="justify-content: center;">
                <span class="mc-type-muted">Tidak ada rekening aktif pada jenis ini.</span>
            </div>
        @endforelse
    </div>
</div>