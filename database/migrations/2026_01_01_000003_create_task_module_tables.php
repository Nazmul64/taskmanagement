<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'display_order']);
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_category_id')->constrained('task_categories')->restrictOnDelete();
            $table->string('title');
            $table->text('description');
            $table->longText('instructions');
            $table->string('reference_url', 2048)->nullable();
            $table->string('image')->nullable();
            $table->decimal('reward_amount', 12, 2);
            $table->enum('required_evidence_type', [
                'screenshot',
                'pdf',
                'screenshot_or_pdf',
                'timer_visit',
                'none',
            ])->default('screenshot');
            $table->unsignedInteger('required_stay_seconds')->default(0);
            $table->boolean('allow_multiple_evidence')->default(false);
            $table->unsignedInteger('max_evidence_size_kb')->default(5120);
            $table->unsignedInteger('max_submissions')->nullable();
            $table->unsignedInteger('daily_availability')->nullable();
            $table->timestamp('start_date')->nullable();
            $table->timestamp('expiration_date')->nullable();
            $table->unsignedInteger('estimated_completion_minutes')->default(5);
            $table->enum('verification_method', ['manual', 'auto_timer'])->default('manual');
            $table->enum('status', ['draft', 'active', 'paused', 'expired'])->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'start_date', 'expiration_date']);
            $table->index(['task_category_id', 'status']);
        });

        Schema::create('task_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_subscription_id')->constrained('user_subscriptions')->cascadeOnDelete();
            $table->date('allocation_date');
            $table->enum('status', ['allocated', 'started', 'submitted', 'completed', 'expired'])->default('allocated');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_timer_at')->nullable();
            $table->string('visit_token', 64)->nullable()->unique();
            $table->timestamps();

            $table->unique(['user_id', 'task_id', 'allocation_date'], 'uniq_user_task_allocation_day');
            $table->index(['user_id', 'allocation_date', 'status']);
        });

        Schema::create('task_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('submission_code', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('tasks')->restrictOnDelete();
            $table->foreignId('user_subscription_id')->constrained('user_subscriptions')->restrictOnDelete();
            $table->foreignId('task_allocation_id')->nullable()->constrained('task_allocations')->nullOnDelete();
            $table->enum('status', [
                'pending',
                'under_review',
                'approved',
                'rejected',
                'resubmission_required',
            ])->default('pending');
            $table->decimal('requested_reward', 12, 2);
            $table->decimal('approved_reward', 12, 2)->nullable();
            $table->boolean('reward_credited')->default(false);
            $table->timestamp('reward_credited_at')->nullable();
            $table->text('user_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'submitted_at']);
            $table->index(['user_id', 'status']);
            $table->index(['task_id', 'status']);
        });

        Schema::create('task_submission_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_submission_id')->constrained('task_submissions')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('file_size_kb');
            $table->string('evidence_type', 30)->default('screenshot'); // screenshot, pdf
            $table->timestamps();

            $table->index('task_submission_id');
        });

        Schema::create('task_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_submission_id')->constrained('task_submissions')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('action', ['under_review', 'approved', 'rejected', 'resubmission_required']);
            $table->string('previous_status', 40);
            $table->string('new_status', 40);
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['task_submission_id', 'created_at']);
        });

        Schema::create('task_reward_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_id')->nullable()->constrained('subscription_plans')->cascadeOnDelete();
            $table->foreignId('task_category_id')->nullable()->constrained('task_categories')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->cascadeOnDelete();
            $table->enum('reward_type', ['fixed', 'multiplier', 'bonus'])->default('fixed');
            $table->decimal('reward_value', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'subscription_plan_id', 'task_category_id'], 'idx_reward_rules_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_reward_rules');
        Schema::dropIfExists('task_reviews');
        Schema::dropIfExists('task_submission_evidences');
        Schema::dropIfExists('task_submissions');
        Schema::dropIfExists('task_allocations');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('task_categories');
    }
};
