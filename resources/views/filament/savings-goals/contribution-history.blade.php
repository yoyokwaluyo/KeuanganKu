<div class="space-y-4">
    @forelse ($contributions as $item)
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="font-medium">
                    {{ $item->type === 'contribution' ? 'Setoran' : 'Penarikan' }}
                </div>

                <div>
                    @if ($item->status === 'posted')
                        <span class="text-sm text-success-600">Aktif</span>
                    @else
                        <span class="text-sm text-danger-600">Dibatalkan</span>
                    @endif
                </div>
            </div>

            <div class="mt-2 text-lg font-semibold">
                Rp {{ rtrim(rtrim(number_format((float) $item->amount, 2, ',', '.'), '0'), ',') }}
            </div>

            <div class="mt-2 space-y-1 text-sm text-gray-500">
                <div>
                    Tanggal:
                    {{ $item->contribution_date?->format('d/m/Y H:i') ?? '-' }}
                </div>

                <div>
                    Rekening:
                    {{ $item->account?->name ?? '-' }}
                </div>

                <div>
                    Dicatat oleh:
                    {{ $item->creator?->name ?? '-' }}
                </div>

                <div>
                    Keterangan:
                    {{ $item->description ?: '-' }}
                </div>

                @if ($item->status === 'void')
                    <div class="text-danger-600">
                        Alasan pembatalan: {{ $item->void_reason }}
                    </div>

                    <div>
                        Dibatalkan oleh:
                        {{ $item->voider?->name ?? '-' }}
                    </div>

                    <div>
                        Tanggal pembatalan:
                        {{ $item->voided_at?->format('d/m/Y H:i') ?? '-' }}
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="py-8 text-center text-sm text-gray-500">
            Belum ada riwayat setoran atau penarikan.
        </div>
    @endforelse
</div>