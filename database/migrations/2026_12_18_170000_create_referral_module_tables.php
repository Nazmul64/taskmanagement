<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 30)->nullable()->unique()->after('wallet_balance');
            $table->foreignId('referred_by_user_id')->nullable()->after('referral_code')->constrained('users')->nullOnDelete();
            $table->decimal('referral_balance', 12, 2)->default(0)->after('wallet_balance');
            $table->boolean('referral_suspended')->default(false)->after('is_active');
        });

        Schema::create('referral_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('code', 30)->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('total_clicks')->default(0);
            $table->unsignedInteger('total_registrations')->default(0);
            $table->timestamps();
        });

        Schema::create('referral_relationships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('child_user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('referral_code_used', 30);
            $table->timestamp('attributed_at')->useCurrent();
            $table->timestamps();

            $table->index('parent_user_id');
        });

        Schema::create('referral_attributions', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_token', 80)->index();
            $table->string('referral_code', 30)->index();
            $table->foreignId('referrer_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('converted_at')->nullable();
            $table->foreignId('converted_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('referral_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            $table->unsignedInteger('max_active_levels')->default(3);
            $table->unsignedInteger('attribution_validity_days')->default(30);
            $table->boolean('auto_approve_commissions')->default(false);
            $table->unsignedInteger('commission_hold_days')->default(0);
            $table->boolean('package_wise_commission_enabled')->default(true);
            $table->decimal('max_total_commission_percent', 6, 2)->default(30.00);
            $table->decimal('min_referral_withdrawal', 12, 2)->default(200.00);
            $table->decimal('max_referral_withdrawal', 12, 2)->default(50000.00);
            $table->decimal('referral_withdrawal_fee_percent', 6, 2)->default(5.00);
            $table->unsignedInteger('daily_withdrawal_limit')->default(3);
            $table->timestamps();
        });

        Schema::create('referral_commission_levels', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('level_number')->unique();
            $table->string('level_name', 100);
            $table->enum('commission_type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('commission_value', 12, 2)->default(0);
            $table->enum('calculation_basis', ['net_amount', 'gross_amount'])->default('net_amount');
            $table->decimal('min_purchase_amount', 12, 2)->default(0);
            $table->decimal('max_commission_amount', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('referral_commission_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->cascadeOnDelete();
            $table->unsignedInteger('level_number');
            $table->enum('commission_type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('commission_value', 12, 2)->default(0);
            $table->decimal('min_purchase_amount', 12, 2)->default(0);
            $table->decimal('max_commission_amount', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['subscription_plan_id', 'level_number'], 'uniq_plan_referral_level');
        });

        Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->string('commission_code', 40)->unique();
            $table->foreignId('beneficiary_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subscription_payment_id')->constrained('subscription_payments')->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->unsignedInteger('level_number');
            $table->enum('commission_type', ['percentage', 'fixed']);
            $table->decimal('commission_rate', 12, 2);
            $table->decimal('purchase_amount', 12, 2);
            $table->decimal('commission_amount', 12, 2);
            $table->enum('status', ['pending', 'approved', 'rejected', 'reversed', 'paid'])->default('pending');
            $table->boolean('credited_to_wallet')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->json('rule_snapshot')->nullable();
            $table->boolean('is_flagged_fraud')->default(false);
            $table->string('fraud_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['subscription_payment_id', 'beneficiary_user_id', 'level_number'], 'uniq_payment_beneficiary_level');
            $table->index(['beneficiary_user_id', 'status']);
            $table->index(['level_number', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('referral_commission_reversals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_commission_id')->constrained('referral_commissions')->cascadeOnDelete();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('reversed_amount', 12, 2);
            $table->string('reason', 500);
            $table->boolean('wallet_deducted')->default(false);
            $table->timestamps();
        });

        Schema::create('referral_click_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_code_id')->constrained('referral_codes')->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('source', 40)->default('web'); // web, app, whatsapp, facebook, telegram, etc.
            $table->timestamps();

            $table->index(['referral_code_id', 'created_at']);
        });

        Schema::create('referral_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('description', 500);
            $table->json('meta')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_audit_logs');
        Schema::dropIfExists('referral_click_logs');
        Schema::dropIfExists('referral_commission_reversals');
        Schema::dropIfExists('referral_commissions');
        Schema::dropIfExists('referral_commission_rules');
        Schema::dropIfExists('referral_commission_levels');
        Schema::dropIfExists('referral_settings');
        Schema::dropIfExists('referral_attributions');
        Schema::dropIfExists('referral_relationships');
        Schema::dropIfExists('referral_codes');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_user_id');
            $table->dropColumn(['referral_code', 'referral_balance', 'referral_suspended']);
        });
    }
};
