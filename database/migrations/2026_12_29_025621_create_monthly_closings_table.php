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
        Schema::create('monthly_closings', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();

            $table->date('period');

            $table->string('status', 20)->default('open');

            // Snapshot laporan
            $table->decimal('total_income', 15, 2)->default(0);

            $table->decimal('total_expense', 15, 2)->default(0);

            $table->decimal('net_cashflow', 15, 2)->default(0);

            // Informasi closing
            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('closed_at')->nullable();

            // Informasi reopen
            $table->foreignId('reopened_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reopened_at')->nullable();

            $table->text('reopen_reason')->nullable();

            $table->timestamps();

            $table->unique(
                ['household_id', 'period'],
                'monthly_closings_household_period_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monthly_closings');
    }
};
