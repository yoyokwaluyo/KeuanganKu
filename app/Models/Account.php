<?php

namespace App\Models;

use App\Enums\AccountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['household_id', 'created_by', 'name', 'type', 'account_number', 'initial_balance', 'opening_balance_date', 'description', 'is_active',])]
class Account extends Model
{
    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'initial_balance' => 'decimal:2',
            'opening_balance_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Transaksi keluar dan pemasukan pada rekening ini
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    // Transfer masuk ke rekening ini
    public function incomingTransactions(): HasMany
    {
        return $this->hasMany(
            Transaction::class,
            'to_account_id'
        );
    }

    public function savingsGoals(): HasMany
    {
        return $this->hasMany(SavingsGoal::class);
    }

    // Saldo dihitung secara dinamis setiap kali data rekening ditampilkan atau diakses
    public function getCurrentBalanceAttribute(): float
    {
        $openingDate = $this->opening_balance_date;

        $income = $this->transactions()
            ->posted()
            ->where('type', 'income')
            ->whereDate('transaction_date', '>=', $openingDate)
            ->sum('amount');

        $expense = $this->transactions()
            ->posted()
            ->where('type', 'expense')
            ->whereDate('transaction_date', '>=', $openingDate)
            ->sum('amount');

        $transferOut = $this->transactions()
            ->posted()
            ->where('type', 'transfer')
            ->whereDate('transaction_date', '>=', $openingDate)
            ->sum('amount');

        $transferIn = $this->incomingTransactions()
            ->posted()
            ->where('type', 'transfer')
            ->whereDate('transaction_date', '>=', $openingDate)
            ->sum('amount');

        return (float) $this->initial_balance
            + (float) $income
            - (float) $expense
            - (float) $transferOut
            + (float) $transferIn;
    }
}
