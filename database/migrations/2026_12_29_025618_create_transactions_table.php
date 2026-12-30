<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();

            $table->foreignId('account_id')
                ->constrained('accounts')
                ->restrictOnDelete();

            $table->foreignId('to_account_id')
                ->nullable()
                ->constrained('accounts')
                ->restrictOnDelete();

            $table->foreignId('category_id')
                ->nullable()
                ->constrained('categories')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('type', 20);

            $table->decimal('amount', 15, 2);

            $table->date('transaction_date');

            $table->text('description')->nullable();

            $table->string('status', 20)->default('posted');

            $table->timestamps();

            // Index laporan bulanan
            $table->index(
                ['household_id', 'transaction_date', 'status'],
                'transactions_household_date_status_index'
            );

            // Index filter berdasarkan jenis transaksi
            $table->index(
                ['household_id', 'type', 'status', 'transaction_date'],
                'transactions_household_type_status_date_index'
            );

            // Index saldo rekening
            $table->index(
                ['account_id', 'transaction_date'],
                'transactions_account_date_index'
            );

            $table->index(
                ['to_account_id', 'transaction_date'],
                'transactions_to_account_date_index'
            );

            // Index kategori
            $table->index(
                ['category_id', 'transaction_date'],
                'transactions_category_date_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
