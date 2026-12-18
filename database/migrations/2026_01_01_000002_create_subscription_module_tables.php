<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('image')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price_bdt', 12, 2)->default(0);
            $table->unsignedInteger('duration_value');
            $table->enum('duration_unit', ['days', 'months', 'years'])->default('months');
            $table->unsignedInteger('daily_task_limit')->default(1);
            $table->unsignedInteger('total_task_limit')->nullable();
            $table->json('task_reward_config')->nullable();
            $table->decimal('max_daily_reward', 12, 2)->nullable();
            $table->decimal('min_withdrawal_eligibility', 12, 2)->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'display_order']);
        });

        Schema::create('subscription_plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_id')
                ->constrained('subscription_plans')
                ->cascadeOnDelete();
            $table->string('feature_key', 100)->nullable();
            $table->string('feature_label');
            $table->string('feature_value')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['subscription_plan_id', 'sort_order']);
        });

        Schema::create('user_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('subscription_code', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->decimal('purchase_amount', 12, 2)->default(0);
            $table->timestamp('activation_date')->nullable();
            $table->timestamp('expiration_date')->nullable();
            $table->enum('status', ['pending', 'active', 'expired', 'suspended'])->default('pending');
            $table->boolean('is_free_grant')->default(false);
            $table->foreignId('granted_by_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'expiration_date']);
        });

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_subscription_id')->constrained('user_subscriptions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 50); // bkash, nagad, rocket, bank, admin_grant
            $table->string('transaction_id', 100)->nullable()->unique();
            $table->string('sender_number', 50)->nullable();
            $table->string('payment_proof')->nullable();
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('subscription_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_subscription_id')->constrained('user_subscriptions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->enum('action', [
                'created',
                'activated',
                'renewed',
                'extended',
                'suspended',
                'resumed',
                'expired',
                'admin_granted',
            ]);
            $table->timestamp('old_expiration_date')->nullable();
            $table->timestamp('new_expiration_date')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['user_subscription_id', 'action']);
        });

        Schema::create('subscription_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_subscription_id')->nullable()->constrained('user_subscriptions')->nullOnDelete();
            $table->string('type', 60); // subscription_activated, expiring_soon, expired, task_approved, task_rejected, resubmission_required
            $table->string('title');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_read', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_notifications');
        Schema::dropIfExists('subscription_history');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('user_subscriptions');
        Schema::dropIfExists('subscription_plan_features');
        Schema::dropIfExists('subscription_plans');
    }
};
