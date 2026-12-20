<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'currency')) {
                $table->string('currency', 10)->default('BDT')->after('country');
            }
            if (! Schema::hasColumn('users', 'kyc_status')) {
                $table->string('kyc_status', 20)->default('unverified')->after('is_active');
            }
            if (! Schema::hasColumn('users', 'kyc_verified')) {
                $table->boolean('kyc_verified')->default(false)->after('kyc_status');
            }
            if (! Schema::hasColumn('users', 'kyc_verified_at')) {
                $table->timestamp('kyc_verified_at')->nullable()->after('kyc_verified');
            }
        });

        Schema::table('site_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('site_settings', 'usdt_to_bdt_rate')) {
                $table->decimal('usdt_to_bdt_rate', 12, 4)->default(120.0000)->after('website_favicon');
            }
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            if (! Schema::hasColumn('payment_methods', 'method_type')) {
                $table->string('method_type', 40)->default('mobile_banking')->after('code');
            }
            if (! Schema::hasColumn('payment_methods', 'currency')) {
                $table->string('currency', 10)->default('BDT')->after('method_type');
            }
            if (! Schema::hasColumn('payment_methods', 'payment_link')) {
                $table->string('payment_link', 500)->nullable()->after('account_number');
            }
        });

        Schema::table('wallet_deposits', function (Blueprint $table) {
            if (! Schema::hasColumn('wallet_deposits', 'currency')) {
                $table->string('currency', 10)->default('BDT')->after('amount');
            }
            if (! Schema::hasColumn('wallet_deposits', 'input_amount')) {
                $table->decimal('input_amount', 14, 4)->nullable()->after('currency');
            }
            if (! Schema::hasColumn('wallet_deposits', 'exchange_rate')) {
                $table->decimal('exchange_rate', 12, 4)->default(1.0000)->after('input_amount');
            }
        });

        Schema::table('wallet_withdrawals', function (Blueprint $table) {
            if (! Schema::hasColumn('wallet_withdrawals', 'currency')) {
                $table->string('currency', 10)->default('BDT')->after('requested_amount');
            }
            if (! Schema::hasColumn('wallet_withdrawals', 'input_amount')) {
                $table->decimal('input_amount', 14, 4)->nullable()->after('currency');
            }
            if (! Schema::hasColumn('wallet_withdrawals', 'exchange_rate')) {
                $table->decimal('exchange_rate', 12, 4)->default(1.0000)->after('input_amount');
            }
        });

        if (! Schema::hasTable('kyc_submissions')) {
            Schema::create('kyc_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('applicant_category', 30)->default('local'); // local, international, student
                $table->string('document_type', 40); // nid, driving_license, passport, birth_certificate
                $table->string('full_name', 160);
                $table->string('document_number', 120);
                $table->string('front_image', 255);
                $table->string('back_image', 255)->nullable();
                $table->string('status', 20)->default('pending'); // pending, approved, rejected
                $table->text('rejection_reason')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }

        // Seed default Binance & TRC20 payment methods if missing so Admin can configure links immediately
        if (Schema::hasTable('payment_methods')) {
            if (! DB::table('payment_methods')->where('code', 'binance')->exists()) {
                DB::table('payment_methods')->insert([
                    'name' => 'Binance Pay (USDT)',
                    'code' => 'binance',
                    'method_type' => 'binance',
                    'currency' => 'USDT',
                    'account_number' => null,
                    'payment_link' => null,
                    'account_type' => 'Binance Pay ID',
                    'instructions' => 'Send USDT via Binance Pay ID or open the payment link below, then submit your Order/Transaction ID and screenshot.',
                    'supports_deposit' => true,
                    'supports_withdrawal' => true,
                    'withdrawal_commission_percent' => 2.00,
                    'is_active' => true,
                    'display_order' => 10,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (! DB::table('payment_methods')->where('code', 'trc20')->exists()) {
                DB::table('payment_methods')->insert([
                    'name' => 'USDT (TRC20)',
                    'code' => 'trc20',
                    'method_type' => 'trc20',
                    'currency' => 'USDT',
                    'account_number' => null,
                    'payment_link' => null,
                    'account_type' => 'TRON TRC20 Network',
                    'instructions' => 'Send only USDT on the TRC20 network to the address below, then submit your TxID hash and screenshot.',
                    'supports_deposit' => true,
                    'supports_withdrawal' => true,
                    'withdrawal_commission_percent' => 2.00,
                    'is_active' => true,
                    'display_order' => 11,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_submissions');

        Schema::table('wallet_withdrawals', function (Blueprint $table) {
            $cols = array_filter(['currency', 'input_amount', 'exchange_rate'], fn ($c) => Schema::hasColumn('wallet_withdrawals', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('wallet_deposits', function (Blueprint $table) {
            $cols = array_filter(['currency', 'input_amount', 'exchange_rate'], fn ($c) => Schema::hasColumn('wallet_deposits', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $cols = array_filter(['method_type', 'currency', 'payment_link'], fn ($c) => Schema::hasColumn('payment_methods', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('site_settings', function (Blueprint $table) {
            if (Schema::hasColumn('site_settings', 'usdt_to_bdt_rate')) {
                $table->dropColumn('usdt_to_bdt_rate');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter(['currency', 'kyc_status', 'kyc_verified', 'kyc_verified_at'], fn ($c) => Schema::hasColumn('users', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
