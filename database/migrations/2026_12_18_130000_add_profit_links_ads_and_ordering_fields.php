<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->decimal('profit_percentage', 8, 2)->default(0)->after('price_bdt');
            $table->string('facebook_url', 2048)->nullable()->after('description');
            $table->string('youtube_url', 2048)->nullable()->after('facebook_url');
            $table->string('website_url', 2048)->nullable()->after('youtube_url');
            $table->boolean('has_website_visit')->default(false)->after('website_url');
            $table->unsignedInteger('website_visit_timer_seconds')->default(30)->after('has_website_visit');
            $table->string('ad_title', 200)->nullable()->after('website_visit_timer_seconds');
            $table->string('ad_url', 2048)->nullable()->after('ad_title');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->integer('display_order')->default(0)->index()->after('status');
            $table->string('platform_type', 40)->default('general')->after('task_category_id');
            $table->boolean('requires_ad_click')->default(false)->after('required_stay_seconds');
            $table->string('ad_title', 200)->nullable()->after('requires_ad_click');
            $table->string('ad_url', 2048)->nullable()->after('ad_title');
        });

        Schema::table('task_allocations', function (Blueprint $table) {
            $table->timestamp('ad_clicked_at')->nullable()->after('completed_timer_at');
        });
    }

    public function down(): void
    {
        Schema::table('task_allocations', function (Blueprint $table) {
            $table->dropColumn('ad_clicked_at');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['display_order', 'platform_type', 'requires_ad_click', 'ad_title', 'ad_url']);
        });

        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn([
                'profit_percentage',
                'facebook_url',
                'youtube_url',
                'website_url',
                'has_website_visit',
                'website_visit_timer_seconds',
                'ad_title',
                'ad_url',
            ]);
        });
    }
};
