<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Household;
use App\Models\SavingsGoal;
use App\Models\SavingsGoalContribution;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Filament\Notifications\Notification;

class SavingsGoalContributionService
{
    public function create(
        Household $household,
        SavingsGoal $goal,
        array $data
    ): SavingsGoalContribution {
        return DB::transaction(function () use ($household, $goal, $data) {
            $lockedGoal = $this->lockGoal($household, $goal);

            $prepared = $this->validateAndPrepare(
                $household,
                $lockedGoal,
                $data
            );

            $contribution = $lockedGoal->contributions()->create([
                ...$prepared,
                'household_id' => $household->getKey(),
                'created_by' => Auth::id(),
            ]);

            $this->syncGoalStatus($lockedGoal);

            return $contribution->refresh();
        });
    }

    public function update(
        Household $household,
        SavingsGoal $goal,
        SavingsGoalContribution $contribution,
        array $data
    ): SavingsGoalContribution {
        return DB::transaction(function () use (
            $household,
            $goal,
            $contribution,
            $data
        ) {
            $lockedGoal = $this->lockGoal($household, $goal);

            $record = $lockedGoal->contributions()
                ->where('household_id', $household->getKey())
                ->lockForUpdate()
                ->findOrFail($contribution->getKey());

            $prepared = $this->validateAndPrepare(
                $household,
                $lockedGoal,
                $data,
                $record
            );

            $record->update($prepared);

            $this->syncGoalStatus($lockedGoal);

            return $record->refresh();
        });
    }

    public function delete(
        Household $household,
        SavingsGoal $goal,
        SavingsGoalContribution $contribution
    ): void {
        DB::transaction(function () use (
            $household,
            $goal,
            $contribution
        ) {
            $lockedGoal = $this->lockGoal($household, $goal);

            $record = $lockedGoal->contributions()
                ->where('household_id', $household->getKey())
                ->lockForUpdate()
                ->findOrFail($contribution->getKey());

            $record->delete();

            $this->syncGoalStatus($lockedGoal);
        });
    }

    private function lockGoal(
        Household $household,
        SavingsGoal $goal
    ): SavingsGoal {
        $record = SavingsGoal::query()
            ->where('household_id', $household->getKey())
            ->lockForUpdate()
            ->findOrFail($goal->getKey());

        if ($record->status === 'cancelled') {
            throw ValidationException::withMessages([
                'type' => 'Target tabungan yang dibatalkan tidak dapat diubah.',
            ]);
        }

        return $record;
    }

    private function validateAndPrepare(
        Household $household,
        SavingsGoal $goal,
        array $data,
        ?SavingsGoalContribution $ignoreContribution = null
    ): array {
        $type = $data['type'] ?? null;

        if (! in_array($type, ['contribution', 'withdrawal'], true)) {
            throw ValidationException::withMessages([
                'type' => 'Jenis kontribusi tidak valid.',
            ]);
        }

        $amount = (float) ($data['amount'] ?? 0);

        if (! is_finite($amount) || $amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal harus lebih besar dari nol.',
            ]);
        }

        $accountId = $data['account_id'] ?? null;

        if (filled($accountId)) {
            $account = Account::query()
                ->where('household_id', $household->getKey())
                ->where('is_active', true)
                ->find($accountId);

            if (! $account) {
                throw ValidationException::withMessages([
                    'account_id' => 'Rekening tidak valid atau tidak aktif.',
                ]);
            }
        } else {
            $accountId = null;
        }

        // Hitung saldo kontribusi sebelum aktivitas yang sedang diedit.
        $query = $goal->contributions();

        if ($ignoreContribution) {
            $query->where(
                'id',
                '!=',
                $ignoreContribution->getKey()
            );
        }

        $totalContribution = (clone $query)
            ->where('type', 'contribution')
            ->sum('amount');

        $totalWithdrawal = (clone $query)
            ->where('type', 'withdrawal')
            ->sum('amount');

        $availableCents = $this->toCents($totalContribution)
            - $this->toCents($totalWithdrawal);

        $requestedCents = $this->toCents($amount);

        if ($type === 'withdrawal' && $requestedCents > $availableCents) {
            $availableAmount = number_format(
                $availableCents / 100,
                0,
                ',',
                '.'
            );

            Notification::make()
                ->danger()
                ->title('Penarikan Melebihi Dana Tersedia')
                ->body(
                    'Dana tabungan yang tersedia hanya Rp ' .
                    $availableAmount .
                    '. Silakan masukkan nominal penarikan yang sesuai.'
                )
                ->persistent()
                ->send();

            throw ValidationException::withMessages([
                'amount' => 'Nominal penarikan melebihi dana tabungan yang tersedia.',
            ]);
        }

        if (blank($data['contribution_date'] ?? null)) {
            throw ValidationException::withMessages([
                'contribution_date' => 'Tanggal kontribusi wajib diisi.',
            ]);
        }

        $date = Carbon::parse(
            $data['contribution_date'],
            config('app.timezone')
        );

        return [
            'account_id' => $accountId,
            'type' => $type,
            'amount' => number_format($amount, 2, '.', ''),
            'contribution_date' => $date->format('Y-m-d H:i:s'),
            'description' => $data['description'] ?? null,
        ];
    }

    private function syncGoalStatus(SavingsGoal $goal): void
    {
        // Target yang dibatalkan tidak diubah otomatis.
        if ($goal->status === 'cancelled') {
            return;
        }

        $totalContribution = $goal->contributions()
            ->where('type', 'contribution')
            ->sum('amount');

        $totalWithdrawal = $goal->contributions()
            ->where('type', 'withdrawal')
            ->sum('amount');

        $collectedCents = $this->toCents($totalContribution)
            - $this->toCents($totalWithdrawal);

        $targetCents = $this->toCents($goal->target_amount);

        $goal->update([
            'status' => $collectedCents >= $targetCents
                ? 'completed'
                : 'active',
        ]);
    }

    private function toCents(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}