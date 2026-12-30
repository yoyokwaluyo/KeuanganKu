<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['household_id', 'account_id', 'name', 'target_amount', 'target_date', 'status', 'description',])]
class SavingsGoal extends Model
{
    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'target_date' => 'date',
        ];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(SavingsGoalContribution::class);
    }

    public function getCollectedAmountAttribute(): float
    {
        $totalContribution = $this->contributions()
            ->where('status', 'posted')
            ->where('type', 'contribution')
            ->sum('amount');

        $totalWithdrawal = $this->contributions()
            ->where('status', 'posted')
            ->where('type', 'withdrawal')
            ->sum('amount');

        return max(
            0,
            (float) $totalContribution - (float) $totalWithdrawal
        );
    }


    public function getProgressPercentageAttribute(): float
    {
        $target = (float) $this->target_amount;

        if ($target <= 0) {
            return 0;
        }

        return min(
            100,
            ($this->collected_amount / $target) * 100
        );
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(
            0,
            (float) $this->target_amount - $this->collected_amount
        );
    }
}
