<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Household;
use App\Models\MonthlyClosing;
use App\Enums\MonthlyClosingStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Filament\Notifications\Notification;

class BudgetService
{
    public function create(Household $household, array $data): Budget
    {
        return DB::transaction(function () use ($household, $data) {
            $prepared = $this->validateAndPrepare(
                $household,
                $data
            );

            $this->ensurePeriodIsOpen(
                $household,
                $prepared['period']
            );

            return $household->budgets()->create($prepared);
        });
    }

    public function update(
        Household $household,
        Budget $budget,
        array $data
    ): Budget {
        return DB::transaction(function () use ($household, $budget, $data) {
            $record = Budget::query()
                ->where('household_id', $household->getKey())
                ->lockForUpdate()
                ->findOrFail($budget->getKey());

            // Periksa periode asal.
            $this->ensurePeriodIsOpen(
                $household,
                $record->period
            );

            $prepared = $this->validateAndPrepare(
                $household,
                $data,
                $record->getKey()
            );

            // Periksa periode tujuan jika periode diubah.
            $this->ensurePeriodIsOpen(
                $household,
                $prepared['period']
            );

            $record->update($prepared);

            return $record->refresh();
        });
    }

    /**
     * Copy seluruh anggaran bulan sebelumnya
     * ke bulan berjalan.
     */
    public function copyPreviousMonth(Household $household): array
    {
        return DB::transaction(function () use ($household) {
            $currentPeriod = now()
                ->startOfMonth()
                ->toDateString();

            $previousPeriod = now()
                ->subMonthNoOverflow()
                ->startOfMonth()
                ->toDateString();

            // Periksa apakah bulan tujuan sudah ditutup.
            $this->ensurePeriodIsOpen(
                $household,
                $currentPeriod
            );

            $sourceBudgets = Budget::query()
                ->where('household_id', $household->getKey())
                ->whereDate('period', $previousPeriod)
                ->orderBy('category_id')
                ->get();

            if ($sourceBudgets->isEmpty()) {
                throw ValidationException::withMessages([
                    'copy' => 'Tidak ditemukan anggaran pada bulan sebelumnya.',
                ]);
            }

            $created = 0;
            $skipped = 0;

            foreach ($sourceBudgets as $source) {
                $exists = Budget::query()
                    ->where('household_id', $household->getKey())
                    ->where('category_id', $source->category_id)
                    ->whereDate('period', $currentPeriod)
                    ->exists();

                if ($exists) {
                    $skipped++;

                    continue;
                }

                Budget::create([
                    'household_id' => $household->getKey(),
                    'category_id' => $source->category_id,
                    'period' => $currentPeriod,
                    'amount' => $source->amount,
                ]);

                $created++;
            }

            return [
                'created' => $created,
                'skipped' => $skipped,
                'source_period' => $previousPeriod,
                'target_period' => $currentPeriod,
            ];
        });
    }

    /**
     * Memeriksa apakah periode sudah terkunci.
     */
    public function isPeriodLocked(
        Household $household,
        Carbon|string $period
    ): bool {
        $period = Carbon::parse($period)
            ->startOfMonth()
            ->toDateString();

        return MonthlyClosing::query()
            ->where('household_id', $household->getKey())
            ->whereDate('period', $period)
            ->where('status', MonthlyClosingStatus::LOCKED->value)
            ->exists();
    }

    /**
     * Memastikan periode masih terbuka.
     */
    private function ensurePeriodIsOpen(
        Household $household,
        Carbon|string $period
    ): void {
        if ($this->isPeriodLocked($household, $period)) {
            throw ValidationException::withMessages([
                'period' => 'Anggaran pada periode ini sudah ditutup. Silakan buka kembali periode melalui menu Tutup Buku untuk melakukan perubahan.',
            ]);
        }
    }

    public function delete(
        Household $household,
        Budget $budget
    ): void {
        DB::transaction(function () use ($household, $budget) {
            $record = Budget::query()
                ->where('household_id', $household->getKey())
                ->lockForUpdate()
                ->findOrFail($budget->getKey());

            // Pastikan periode belum ditutup.
            $this->ensurePeriodIsOpen(
                $household,
                $record->period
            );

            $record->delete();

        });
        
        Notification::make()
            ->success()
            ->title('Anggaran Berhasil Dihapus')
            ->body('Data anggaran berhasil dihapus.')
            ->send();
    }

    private function validateAndPrepare(
        Household $household,
        array $data,
        ?int $ignoreId = null
    ): array {
        $category = Category::query()
            ->where('household_id', $household->getKey())
            ->whereKey($data['category_id'] ?? null)
            ->where('type', 'expense')
            ->where('is_active', true)
            ->first();

        if (! $category) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori pengeluaran tidak valid atau tidak aktif.',
            ]);
        }

        $period = Carbon::parse($data['period'])
            ->startOfMonth()
            ->toDateString();

        // Create tidak boleh menggunakan bulan sebelumnya.
        if (
            ! $ignoreId &&
            Carbon::parse($period)->lt(now()->startOfMonth())
        ) {
            throw ValidationException::withMessages([
                'period' => 'Anggaran hanya dapat dibuat untuk bulan berjalan atau bulan berikutnya.',
            ]);
        }

        $duplicate = Budget::query()
            ->where('household_id', $household->getKey())
            ->where('category_id', $category->getKey())
            ->whereDate('period', $period)
            ->when(
                $ignoreId,
                fn ($query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();

        if ($duplicate) {
            Notification::make()
                ->warning()
                ->title('Anggaran Sudah Tersedia')
                ->body(
                    'Anggaran untuk kategori "' . $category->name .
                    '" pada periode ' .
                    Carbon::parse($period)->translatedFormat('F Y') .
                    ' sudah tersedia. Silakan gunakan kategori lain atau edit anggaran yang sudah ada.'
                )
                ->duration(5000)
                ->send();

            throw ValidationException::withMessages([
                'category_id' => 'Anggaran untuk kategori ini pada bulan tersebut sudah tersedia.',
            ]);
        }

        $amount = (float) ($data['amount'] ?? 0);

        if ($amount <= 0) {
            Notification::make()
                ->warning()
                ->title('Nominal anggaran harus lebih besar dari nol.')
                ->body(
                    'Nominal anggaran harus lebih besar dari nol.'
                )
                ->duration(5000)
                ->send();

            throw ValidationException::withMessages([
                'amount' => 'Nominal anggaran harus lebih besar dari nol.',
            ]);
        }

        return [
            'category_id' => $category->getKey(),
            'period' => $period,
            'amount' => number_format($amount, 2, '.', ''),
        ];
    }
}