<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            if (! Schema::hasColumn('subscription_plans', 'per_task_reward')) {
                $table->decimal('per_task_reward', 12, 2)->nullable()->after('daily_task_limit');
            }
            if (! Schema::hasColumn('subscription_plans', 'task_reset_hours')) {
                $table->unsignedSmallInteger('task_reset_hours')->default(12)->after('per_task_reward');
            }
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $cols = array_filter(
                ['per_task_reward', 'task_reset_hours'],
                fn ($c) => Schema::hasColumn('subscription_plans', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
