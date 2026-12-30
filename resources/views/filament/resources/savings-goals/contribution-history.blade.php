@php
    $contributionItems = $contributions->where('type', 'contribution');
    $withdrawalItems = $contributions->where('type', 'withdrawal');

    $totalContribution = (float) $contributionItems->sum('amount');
    $totalWithdrawal = (float) $withdrawalItems->sum('amount');
    $netTotal = $totalContribution - $totalWithdrawal;

    $formatRupiah = fn ($amount) => 'Rp ' . rtrim(
        rtrim(number_format((float) $amount, 2, ',', '.'), '0'),
        ','
    );
@endphp

<div style="display: flex; flex-direction: column; gap: 20px; font-family: inherit;">

    {{-- Summary Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px;">
        {{-- Dana Terkumpul --}}
        <div style="border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px 16px; background: #ffffff; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                <span style="font-size: 12px; font-weight: 500; color: #6b7280;">Target Dana</span>
                <x-filament::icon icon="heroicon-o-wallet" style="width: 16px; height: 16px; color: #9ca3af;" />
            </div>
            <div style="font-size: 18px; font-weight: 700; color: #111827; letter-spacing: -0.02em;">
                {{ $formatRupiah($record->target_amount) }}
            </div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">
                Total dana yang ingin di capai
            </div>
        </div>

        {{-- Total Setoran --}}
        <div style="border: 1px solid #bbf7d0; border-radius: 12px; padding: 14px 16px; background: #f0fdf4; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                <span style="font-size: 12px; font-weight: 500; color: #15803d;">Total Setoran</span>
                <x-filament::icon icon="heroicon-o-arrow-trending-up" style="width: 16px; height: 16px; color: #16a34a;" />
            </div>
            <div style="font-size: 18px; font-weight: 700; color: #15803d; letter-spacing: -0.02em;">
                + {{ $formatRupiah($totalContribution) }}
            </div>
            <div style="font-size: 11px; color: #16a34a; margin-top: 4px;">
                {{ $contributionItems->count() }} kali setoran
            </div>
        </div>

        {{-- Total Penarikan --}}
        <div style="border: 1px solid #fecaca; border-radius: 12px; padding: 14px 16px; background: #fef2f2; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                <span style="font-size: 12px; font-weight: 500; color: #b91c1c;">Total Penarikan</span>
                <x-filament::icon icon="heroicon-o-arrow-trending-down" style="width: 16px; height: 16px; color: #dc2626;" />
            </div>
            <div style="font-size: 18px; font-weight: 700; color: #b91c1c; letter-spacing: -0.02em;">
                - {{ $formatRupiah($totalWithdrawal) }}
            </div>
            <div style="font-size: 11px; color: #dc2626; margin-top: 4px;">
                {{ $withdrawalItems->count() }} kali penarikan
            </div>
        </div>
    </div>

    {{-- History Section --}}
    <div style="display: flex; flex-direction: column; gap: 12px;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 4px;">
            <h3 style="margin: 0; font-size: 14px; font-weight: 600; color: #111827;">
                Detail Riwayat Kontribusi
            </h3>
            <span style="font-size: 12px; font-weight: 500; color: #4b5563; background: #f3f4f6; padding: 2px 10px; border-radius: 9999px;">
                {{ $contributions->count() }} data
            </span>
        </div>

        @forelse ($contributions as $item)
            @php
                $isContribution = $item->type === 'contribution';
                $accentColor = $isContribution ? '#16a34a' : '#dc2626';
                $accentBg = $isContribution ? '#dcfce7' : '#fee2e2';
            @endphp

            <div style="border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px 16px; background: #ffffff; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
                {{-- Header Row --}}
                <div style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <div style="display: flex; align-items: flex-start; gap: 12px;">
                        {{-- Icon Box --}}
                        <div style="width: 36px; height: 36px; border-radius: 10px; background: {{ $accentBg }}; color: {{ $accentColor }}; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px;">
                            <x-filament::icon
                                :icon="$isContribution ? 'heroicon-m-arrow-down-left' : 'heroicon-m-arrow-up-right'"
                                style="width: 18px; height: 18px;"
                            />
                        </div>

                        {{-- Info Utama --}}
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <span style="font-size: 14px; font-weight: 600; color: #111827;">
                                    Aktivitas #{{ $loop->iteration }}
                                </span>
                                <x-filament::badge :color="$isContribution ? 'success' : 'danger'" size="sm">
                                    {{ $isContribution ? 'Setoran' : 'Penarikan' }}
                                </x-filament::badge>
                            </div>

                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-top: 6px; font-size: 12px; color: #6b7280;">
                                <span style="display: inline-flex; align-items: center; gap: 4px;">
                                    <x-filament::icon icon="heroicon-o-calendar" style="width: 14px; height: 14px;" />
                                    {{ $item->contribution_date?->format('d/m/Y H:i') ?? '-' }}
                                </span>
                                <span style="display: inline-flex; align-items: center; gap: 4px;">
                                    <x-filament::icon icon="heroicon-o-building-library" style="width: 14px; height: 14px;" />
                                    {{ $item->account?->name ?? 'Rekening tidak ditentukan' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Nominal & Waktu Catat --}}
                    <div style="text-align: right;">
                        <div style="font-size: 16px; font-weight: 700; color: {{ $accentColor }}; letter-spacing: -0.01em;">
                            {{ $isContribution ? '+' : '-' }} {{ $formatRupiah($item->amount) }}
                        </div>
                        <div style="font-size: 11px; color: #9ca3af; margin-top: 4px;">
                            Dicatat: {{ $item->created_at?->format('d/m/Y H:i') ?? '-' }}
                        </div>
                    </div>
                </div>

                {{-- Keterangan --}}
                @if (filled($item->description))
                    <div style="margin-top: 12px; padding: 8px 12px; background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 8px; font-size: 12px; color: #374151;">
                        <span style="font-weight: 600; color: #6b7280;">Keterangan:</span>
                        {{ $item->description }}
                    </div>
                @endif
            </div>
        @empty
            <div style="border: 1px dashed #d1d5db; border-radius: 12px; padding: 32px 16px; text-align: center; background: #f9fafb;">
                <x-filament::icon icon="heroicon-o-inbox" style="width: 32px; height: 32px; color: #9ca3af; margin: 0 auto;" />
                <div style="font-size: 14px; font-weight: 500; color: #374151; margin-top: 8px;">
                    Belum ada riwayat kontribusi
                </div>
                <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                    Aktivitas setoran dan penarikan tabungan akan muncul di sini.
                </div>
            </div>
        @endforelse
    </div>

</div>