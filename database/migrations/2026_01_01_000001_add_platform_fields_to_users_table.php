<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->unique()->after('email');
            $table->enum('role', ['super_admin', 'admin', 'user'])->default('user')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->decimal('wallet_balance', 14, 2)->default(0)->after('is_active');
            $table->softDeletes();

            $table->index(['role', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'is_active']);
            $table->dropColumn(['phone', 'role', 'is_active', 'wallet_balance', 'deleted_at']);
        });
    }
};
