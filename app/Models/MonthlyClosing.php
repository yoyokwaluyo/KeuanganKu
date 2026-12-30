<?php

namespace App\Models;

use App\Enums\MonthlyClosingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['household_id', 'period', 'status', 'total_income', 'total_expense', 'net_cashflow', 'closed_by', 'closed_at', 'reopened_by', 'reopened_at', 'reopen_reason',])]
class MonthlyClosing extends Model
{
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'status' => MonthlyClosingStatus::class,
            'total_income' => 'decimal:2',
            'total_expense' => 'decimal:2',
            'net_cashflow' => 'decimal:2',
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
        ];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function reopenedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }
}
