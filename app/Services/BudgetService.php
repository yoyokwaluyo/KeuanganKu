<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Household;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class BudgetService
{
    public function create(Household $household, array $data): Budget
    {
        return DB::transaction(function () use ($household, $data) {
            $prepared = $this->validateAndPrepare($household, $data);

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

            $prepared = $this->validateAndPrepare(
                $household,
                $data,
                $record->getKey()
            );

            $record->update($prepared);

            return $record->refresh();
        });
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
            throw ValidationException::withMessages([
                'category_id' => 'Anggaran untuk kategori ini pada bulan tersebut sudah tersedia.',
            ]);
        }

        $amount = (float) ($data['amount'] ?? 0);

        if ($amount <= 0) {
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