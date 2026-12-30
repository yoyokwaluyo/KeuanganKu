<?php

namespace App\Services;

use App\Models\Household;
use App\Models\SavingsGoal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SavingsGoalService
{
    public function create(
        Household $household,
        array $data
    ): SavingsGoal {
        return DB::transaction(function () use ($household, $data) {
            $amount = (float) ($data['target_amount'] ?? 0);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'target_amount' => 'Nominal target harus lebih besar dari nol.',
                ]);
            }

            return $household->savingsGoals()->create([
                'name' => trim($data['name']),
                'target_amount' => number_format($amount, 2, '.', ''),
                'target_date' => $data['target_date'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => 'active',
            ]);
        });
    }

    public function update(
        Household $household,
        SavingsGoal $goal,
        array $data
    ): SavingsGoal {
        return DB::transaction(function () use (
            $household,
            $goal,
            $data
        ) {
            $record = SavingsGoal::query()
                ->where('household_id', $household->getKey())
                ->lockForUpdate()
                ->findOrFail($goal->getKey());

            $amount = (float) ($data['target_amount'] ?? 0);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'target_amount' => 'Nominal target harus lebih besar dari nol.',
                ]);
            }

            $record->update([
                'name' => trim($data['name']),
                'target_amount' => number_format($amount, 2, '.', ''),
                'target_date' => $data['target_date'] ?? null,
                'description' => $data['description'] ?? null,
            ]);

            $this->syncGoalStatus($record);

            return $record->refresh();
        });
    }

    private function syncGoalStatus(SavingsGoal $goal): void
    {
        if ($goal->status === 'cancelled') {
            return;
        }

        $contributed = (float) $goal->contributions()
            ->where('type', 'contribution')
            ->sum('amount');

        $withdrawn = (float) $goal->contributions()
            ->where('type', 'withdrawal')
            ->sum('amount');

        $collected = $contributed - $withdrawn;

        $goal->update([
            'status' => $collected >= (float) $goal->target_amount
                ? 'completed'
                : 'active',
        ]);
    }
}