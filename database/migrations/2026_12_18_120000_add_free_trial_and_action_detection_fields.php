<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_allocations', function (Blueprint $table) {
            $table->unsignedBigInteger('user_subscription_id')->nullable()->change();
            $table->boolean('is_free_trial')->default(false)->after('user_subscription_id');
            $table->timestamp('action_opened_at')->nullable()->after('started_at');
            $table->string('detected_platform', 40)->nullable()->after('action_opened_at');
            $table->unsignedInteger('actual_stay_seconds')->default(0)->after('completed_timer_at');
        });

        Schema::table('task_submissions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_subscription_id')->nullable()->change();
            $table->boolean('is_free_trial')->default(false)->after('user_subscription_id');
            $table->boolean('action_verified')->default(false)->after('reward_credited_at');
            $table->unsignedInteger('actual_stay_seconds')->default(0)->after('action_verified');
            $table->json('verification_meta')->nullable()->after('actual_stay_seconds');
        });

        Schema::table('task_submission_evidences', function (Blueprint $table) {
            $table->string('file_hash', 64)->nullable()->index()->after('evidence_type');
        });
    }

    public function down(): void
    {
        Schema::table('task_submission_evidences', function (Blueprint $table) {
            $table->dropColumn('file_hash');
        });

        Schema::table('task_submissions', function (Blueprint $table) {
            $table->dropColumn(['is_free_trial', 'action_verified', 'actual_stay_seconds', 'verification_meta']);
        });

        Schema::table('task_allocations', function (Blueprint $table) {
            $table->dropColumn(['is_free_trial', 'action_opened_at', 'detected_platform', 'actual_stay_seconds']);
        });
    }
};
