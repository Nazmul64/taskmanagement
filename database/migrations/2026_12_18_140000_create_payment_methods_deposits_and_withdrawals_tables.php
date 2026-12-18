<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120); // e.g. bKash Personal, Nagad Merchant, Rocket, City Bank
            $table->string('code', 60)->unique(); // e.g. bkash, nagad, rocket, bank, manual
            $table->string('account_number', 120)->nullable(); // Admin's receiving number/account
            $table->string('account_type', 80)->nullable(); // Personal / Agent / Merchant / Bank Account
            $table->text('instructions')->nullable();
            $table->boolean('supports_deposit')->default(true);
            $table->boolean('supports_withdrawal')->default(true);
            $table->decimal('withdrawal_commission_percent', 6, 2)->default(5.00);
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();
        });

        Schema::create('wallet_deposits', function (Blueprint $table) {
            $table->id();
            $table->string('deposit_code', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('payment_method_name', 120);
            $table->decimal('amount', 12, 2);
            $table->string('sender_number', 60);
            $table->string('transaction_id', 120)->unique();
            $table->string('payment_proof')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('admin_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('wallet_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->string('withdrawal_code', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('payment_method_name', 120);
            $table->string('account_number', 120); // Customer's receiving number/account
            $table->decimal('requested_amount', 12, 2);
            $table->decimal('commission_percent', 6, 2)->default(0);
            $table->decimal('commission_amount', 12, 2)->default(0);
            $table->decimal('net_payable_amount', 12, 2);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('admin_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_withdrawals');
        Schema::dropIfExists('wallet_deposits');
        Schema::dropIfExists('payment_methods');
    }
};
