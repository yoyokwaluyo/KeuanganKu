<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('savings_goal_contributions', function (Blueprint $table) {
            $table->string('status', 20)
                ->default('posted')
                ->after('type');

            $table->text('void_reason')
                ->nullable()
                ->after('description');

            $table->foreignId('voided_by')
                ->nullable()
                ->after('created_by')
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('voided_at')
                ->nullable()
                ->after('contribution_date');

            $table->index(
                ['savings_goal_id', 'status'],
                'savings_contributions_goal_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('savings_goal_contributions', function (Blueprint $table) {
            $table->dropForeign(['voided_by']);

            $table->dropIndex(
                'savings_contributions_goal_status_index'
            );

            $table->dropColumn([
                'status',
                'void_reason',
                'voided_by',
                'voided_at',
            ]);
        });
    }
};