
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_goal_contributions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('household_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('savings_goal_id')
                ->constrained('savings_goals')
                ->cascadeOnDelete();

            $table->foreignId('account_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('type', 20); // contribution / withdrawal

            $table->decimal('amount', 15, 2);

            $table->dateTime('contribution_date');

            $table->string('description', 1000)->nullable();

            $table->timestamps();

            $table->index([
                'household_id',
                'savings_goal_id',
                'contribution_date',
            ], 'savings_contributions_goal_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_goal_contributions');
    }
};