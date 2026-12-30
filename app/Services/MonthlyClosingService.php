<?php

namespace App\Services;

use App\Enums\MonthlyClosingStatus;
use App\Models\Household;
use App\Models\MonthlyClosing;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Filament\Facades\Filament;

class MonthlyClosingService
{
    /**
     * Tutup buku bulanan.
     */
    public function close(
        Household $household,
        string $period
    ): MonthlyClosing {
        return DB::transaction(function () use ($household, $period) {

            // Lock household untuk mencegah proses transaksi
            // berjalan bersamaan dengan proses tutup buku.
            $lockedHousehold = Household::query()
                ->whereKey($household->getKey())
                ->lockForUpdate()
                ->firstOrFail();
                
            $this->ensureCanManage($lockedHousehold);

            $date = Carbon::parse($period)->startOfMonth();

            // Periode yang belum selesai tidak boleh ditutup.
            if ($date->greaterThanOrEqualTo(
                now(config('app.timezone'))->startOfMonth()
            )) {
                throw ValidationException::withMessages([
                    'period' => 'Tutup buku hanya dapat dilakukan untuk bulan yang sudah berlalu.',
                ]);
            }

            $periodStart = $date->copy()->startOfMonth();
            $periodEnd = $date->copy()->endOfMonth();

            $closing = MonthlyClosing::query()
                ->where('household_id', $lockedHousehold->getKey())
                ->whereDate('period', $date->toDateString())
                ->lockForUpdate()
                ->first();

            if (
                $closing?->status === MonthlyClosingStatus::LOCKED
            ) {
                throw ValidationException::withMessages([
                    'period' => 'Periode ini sudah dalam kondisi terkunci.',
                ]);
            }

            // Ambil transaksi posted pada periode tersebut.
            $transactions = Transaction::query()
                ->where('household_id', $lockedHousehold->getKey())
                ->where('status', 'posted')
                ->whereBetween('transaction_date', [
                    $periodStart->format('Y-m-d H:i:s'),
                    $periodEnd->format('Y-m-d H:i:s'),
                ]);

            $totalIncome = (clone $transactions)
                ->where('type', 'income')
                ->sum('amount');

            $totalExpense = (clone $transactions)
                ->where('type', 'expense')
                ->sum('amount');

            $netCashflow = (float) $totalIncome - (float) $totalExpense;

            $data = [
                'period' => $date->toDateString(),
                'status' => MonthlyClosingStatus::LOCKED,
                'total_income' => number_format(
                    (float) $totalIncome,
                    2,
                    '.',
                    ''
                ),
                'total_expense' => number_format(
                    (float) $totalExpense,
                    2,
                    '.',
                    ''
                ),
                'net_cashflow' => number_format(
                    $netCashflow,
                    2,
                    '.',
                    ''
                ),
                'closed_by' => Filament::auth()->id(),
                'closed_at' => now(config('app.timezone')),
            ];

            if ($closing) {
                $closing->update($data);

                return $closing->refresh();
            }

            return $lockedHousehold->monthlyClosings()->create($data);
        });
    }

    /**
     * Buka kembali periode yang sudah dikunci.
     */
    public function reopen(
        Household $household,
        MonthlyClosing $closing,
        string $reason
    ): MonthlyClosing {
        return DB::transaction(function () use (
            $household,
            $closing,
            $reason
        ) {

            $lockedHousehold = Household::query()
                ->whereKey($household->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            
            $this->ensureCanManage($lockedHousehold);

            $record = MonthlyClosing::query()
                ->where('household_id', $lockedHousehold->getKey())
                ->whereKey($closing->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->status !== MonthlyClosingStatus::LOCKED) {
                throw ValidationException::withMessages([
                    'reason' => 'Periode ini tidak sedang dalam kondisi terkunci.',
                ]);
            }

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'Alasan membuka kembali periode wajib diisi.',
                ]);
            }

            $record->update([
                'status' => MonthlyClosingStatus::OPEN,
                'reopened_by' => Filament::auth()->id(),
                'reopened_at' => now(config('app.timezone')),
                'reopen_reason' => $reason,
            ]);

            return $record->refresh();
        });
    }

    private function ensureCanManage(Household $household): void
    {
        $userId = Filament::auth()->id();

        $allowed = $household->members()
            ->where('user_id', $userId)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();

        if (! $allowed) {
            throw ValidationException::withMessages([
                'period' => 'Hanya Owner dan Admin yang dapat mengelola tutup buku.',
            ]);
        }
    }
}