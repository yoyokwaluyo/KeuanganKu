<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Category;
use App\Models\Household;
use App\Models\MonthlyClosing;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;

class TransactionService
{
    public function create(Household $household, array $data): Transaction
    {
        return DB::transaction(function () use ($household, $data) {
            Household::query()
                ->whereKey($household->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $data = $this->validateAndPrepare($household, $data);

            return $household->transactions()->create([
                ...$data,
                'created_by' => Filament::auth()->id(),
                'status' => 'posted',
            ]);
        });
    }

    public function update(
        Household $household,
        Transaction $transaction,
        array $data
    ): Transaction {
        return DB::transaction(function () use (
            $household,
            $transaction,
            $data
        ) {
            Household::query()
                ->whereKey($household->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $record = Transaction::query()
                ->whereKey($transaction->getKey())
                ->where('household_id', $household->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->status->value === 'void') {
                throw ValidationException::withMessages([
                    'amount' => 'Transaksi yang sudah dibatalkan tidak dapat diedit.',
                ]);
            }

            // Periksa periode transaksi lama.
            $this->ensureMonthIsOpen(
                $household,
                $record->transaction_date->format('Y-m-d H:i:s')
            );

            // Periksa periode transaksi baru.
            $data = $this->validateAndPrepare(
                $household,
                $data,
                $record->getKey()
            );

            $record->update($data);

            return $record->refresh();
        });
    }

    private function validateAndPrepare(
        Household $household,
        array $data,
        ?int $ignoreTransactionId = null
    ): array {
        $type = $data['type'] ?? null;

        if (! in_array($type, ['income', 'expense', 'transfer'], true)) {
            throw ValidationException::withMessages([
                'type' => 'Jenis transaksi tidak valid.',
            ]);
        }

        $amount = (float) ($data['amount'] ?? 0);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal transaksi harus lebih besar dari nol.',
            ]);
        }

        $amountCents = (int) round($amount * 100);

        $date = Carbon::parse($data['transaction_date'])
            ->timezone(config('app.timezone'))
            ->format('Y-m-d H:i:s');

        $this->ensureMonthIsOpen($household, $date);

        $source = Account::query()
            ->where('household_id', $household->getKey())
            ->whereKey($data['account_id'] ?? null)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (! $source) {
            throw ValidationException::withMessages([
                'account_id' => 'Rekening sumber tidak ditemukan atau tidak aktif.',
            ]);
        }

        $toAccountId = null;
        $categoryId = null;

        if ($type === 'transfer') {
            $toAccount = Account::query()
                ->where('household_id', $household->getKey())
                ->whereKey($data['to_account_id'] ?? null)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $toAccount) {
                throw ValidationException::withMessages([
                    'to_account_id' => 'Rekening tujuan tidak ditemukan atau tidak aktif.',
                ]);
            }

            if ($source->is($toAccount)) {
                throw ValidationException::withMessages([
                    'to_account_id' => 'Rekening sumber dan tujuan tidak boleh sama.',
                ]);
            }

            $toAccountId = $toAccount->getKey();
        } else {
            $category = Category::query()
                ->where('household_id', $household->getKey())
                ->whereKey($data['category_id'] ?? null)
                ->where('type', $type)
                ->where('is_active', true)
                ->first();

            if (! $category) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori tidak sesuai dengan jenis transaksi atau tidak aktif.',
                ]);
            }

            $categoryId = $category->getKey();
        }

        if (in_array($type, ['expense', 'transfer'], true)) {
            $availableCents = $this->getAccountBalanceCents(
                $household,
                $source,
                $ignoreTransactionId
            );

            // if ($amountCents > $availableCents) {
            //     throw ValidationException::withMessages([
            //         'amount' => 'Saldo rekening tidak mencukupi. Saldo tersedia: Rp '
            //             . number_format($availableCents / 100, 2, ',', '.'),
            //     ]);
            // }
            if ($amountCents > $availableCents) {
                Notification::make()
                    ->danger()
                    ->title('Saldo Tidak Mencukupi')
                    ->body(
                        'Nominal transaksi melebihi saldo rekening yang tersedia. Silakan periksa nominal atau pilih rekening lain.'
                    )
                    ->duration(5000)
                    ->send();

                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Saldo rekening tidak mencukupi untuk transaksi ini.',
                ]);
            }
        }

        return [
            'type' => $type,
            'account_id' => $source->getKey(),
            'to_account_id' => $toAccountId,
            'category_id' => $categoryId,
            'amount' => number_format($amountCents / 100, 2, '.', ''),
            'transaction_date' => $date,
            'description' => $data['description'] ?? null,
        ];
    }

    private function ensureMonthIsOpen(
        Household $household,
        string $date
    ): void {
        $period = Carbon::parse($date)->startOfMonth()->toDateString();

        $closing = MonthlyClosing::query()
            ->where('household_id', $household->getKey())
            ->whereDate('period', $period)
            ->first();

        $status = $closing?->status;

        $status = $status instanceof \BackedEnum
            ? $status->value
            : $status;

        if ($status === 'locked') {
            Notification::make()
                ->danger()
                ->title('Periode Transaksi Terkunci')
                ->body(
                    'Transaksi pada bulan ' .
                    Carbon::parse($date)->translatedFormat('F Y') .
                    ' tidak dapat ditambahkan atau diubah karena periode sudah ditutup.'
                )
                ->persistent()
                ->send();

            throw ValidationException::withMessages([
                'transaction_date' => 'Bulan transaksi sudah dikunci. Transaksi tidak dapat dibuat atau diubah.',
            ]);
        }
    }

    private function getAccountBalanceCents(
        Household $household,
        Account $account,
        ?int $ignoreTransactionId = null
    ): int {
        $query = Transaction::query()
            ->where('household_id', $household->getKey())
            ->where('status', 'posted');

        if ($ignoreTransactionId !== null) {
            $query->where('id', '!=', $ignoreTransactionId);
        }

        $income = (clone $query)
            ->where('type', 'income')
            ->where('account_id', $account->getKey())
            ->sum('amount');

        $expense = (clone $query)
            ->where('type', 'expense')
            ->where('account_id', $account->getKey())
            ->sum('amount');

        $transferOut = (clone $query)
            ->where('type', 'transfer')
            ->where('account_id', $account->getKey())
            ->sum('amount');

        $transferIn = (clone $query)
            ->where('type', 'transfer')
            ->where('to_account_id', $account->getKey())
            ->sum('amount');

        $initialBalance = (float) $account->initial_balance;

        return (int) round(
            (
                $initialBalance
                + (float) $income
                - (float) $expense
                - (float) $transferOut
                + (float) $transferIn
            ) * 100
        );
    }

    public function void(
        Household $household,
        Transaction $transaction
    ): Transaction {
        return DB::transaction(function () use ($household, $transaction) {

            Household::query()
                ->whereKey($household->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $record = Transaction::query()
                ->whereKey($transaction->getKey())
                ->where('household_id', $household->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->status->value === 'void') {
                throw ValidationException::withMessages([
                    'status' => 'Transaksi ini sudah dibatalkan sebelumnya.',
                ]);
            }

            // Periksa apakah periode transaksi masih terbuka.
            $this->ensureMonthIsOpen(
                $household,
                $record->transaction_date->format('Y-m-d H:i:s')
            );

            $record->update([
                'status' => 'void',
            ]);

            return $record->refresh();
        });
    }

    public function delete(
        Household $household,
        Transaction $transaction
    ): void {
        DB::transaction(function () use ($household, $transaction) {

            Household::query()
                ->whereKey($household->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $record = Transaction::query()
                ->whereKey($transaction->getKey())
                ->where('household_id', $household->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $status = $record->status instanceof \BackedEnum
                ? $record->status->value
                : $record->status;

            if ($status !== 'posted') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya transaksi aktif yang dapat dihapus.',
                ]);
            }

            // Periksa apakah periode transaksi masih terbuka.
            $this->ensureMonthIsOpen(
                $household,
                $record->transaction_date->format('Y-m-d H:i:s')
            );

            // Hapus transaksi secara permanen.
            $record->delete();
        });
    }

}