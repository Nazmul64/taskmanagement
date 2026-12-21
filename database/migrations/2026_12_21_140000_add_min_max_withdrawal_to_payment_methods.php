<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_methods')) {
            return;
        }

        Schema::table('payment_methods', function (Blueprint $table) {
            if (! Schema::hasColumn('payment_methods', 'min_withdrawal_amount')) {
                $table->decimal('min_withdrawal_amount', 12, 2)->nullable()->after('withdrawal_commission_percent');
            }
            if (! Schema::hasColumn('payment_methods', 'max_withdrawal_amount')) {
                $table->decimal('max_withdrawal_amount', 12, 2)->nullable()->after('min_withdrawal_amount');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('payment_methods')) {
            return;
        }

        Schema::table('payment_methods', function (Blueprint $table) {
            $drops = [];
            if (Schema::hasColumn('payment_methods', 'min_withdrawal_amount')) {
                $drops[] = 'min_withdrawal_amount';
            }
            if (Schema::hasColumn('payment_methods', 'max_withdrawal_amount')) {
                $drops[] = 'max_withdrawal_amount';
            }
            if (! empty($drops)) {
                $table->dropColumn($drops);
            }
        });
    }
};
