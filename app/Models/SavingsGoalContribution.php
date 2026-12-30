<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'household_id',
    'savings_goal_id',
    'account_id',
    'created_by',
    'voided_by',
    'type',
    'status',
    'amount',
    'contribution_date',
    'description',
    'void_reason',
    'voided_at',
])]
class SavingsGoalContribution extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'contribution_date' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function savingsGoal(): BelongsTo
    {
        return $this->belongsTo(SavingsGoal::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}