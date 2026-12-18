<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('client_locked_balance', 12, 2)->default(0)->after('referral_balance');
            $table->decimal('client_total_spent', 12, 2)->default(0)->after('client_locked_balance');
            $table->unsignedInteger('client_max_active_jobs')->default(5)->after('client_total_spent');
            $table->string('country', 80)->default('Bangladesh')->after('phone');
        });

        Schema::table('task_categories', function (Blueprint $table) {
            $table->json('subcategories')->nullable()->after('description');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->enum('posted_by_role', ['admin', 'client'])->default('admin')->after('created_by');
            $table->foreignId('client_user_id')->nullable()->after('posted_by_role')->constrained('users')->nullOnDelete();
            $table->string('subcategory_name', 150)->nullable()->after('task_category_id');
            $table->enum('location_type', ['international', 'specific'])->default('international')->after('platform_type');
            $table->json('target_countries')->nullable()->after('location_type');
            $table->json('proof_requirements')->nullable()->after('required_evidence_type');
            $table->unsignedInteger('worker_limit')->nullable()->after('max_submissions');
            $table->decimal('total_budget', 12, 2)->default(0)->after('worker_limit');
            $table->enum('approval_status', ['approved', 'pending_admin', 'rejected'])->default('approved')->after('status');
            $table->text('admin_rejection_reason')->nullable()->after('approval_status');

            $table->index(['posted_by_role', 'approval_status']);
            $table->index('client_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_user_id');
            $table->dropColumn([
                'posted_by_role',
                'subcategory_name',
                'location_type',
                'target_countries',
                'proof_requirements',
                'worker_limit',
                'total_budget',
                'approval_status',
                'admin_rejection_reason',
            ]);
        });

        Schema::table('task_categories', function (Blueprint $table) {
            $table->dropColumn('subcategories');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['client_locked_balance', 'client_total_spent', 'client_max_active_jobs', 'country']);
        });
    }
};
