<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('site_settings', 'social_posts_enabled')) {
                $table->boolean('social_posts_enabled')->default(true)->after('usdt_to_bdt_rate');
            }
            if (! Schema::hasColumn('site_settings', 'social_image_posts_enabled')) {
                $table->boolean('social_image_posts_enabled')->default(true)->after('social_posts_enabled');
            }
        });

        Schema::table('social_posts', function (Blueprint $table) {
            if (! Schema::hasColumn('social_posts', 'shared_post_id')) {
                $table->foreignId('shared_post_id')->nullable()->after('image')->constrained('social_posts')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('social_posts', function (Blueprint $table) {
            if (Schema::hasColumn('social_posts', 'shared_post_id')) {
                $table->dropConstrainedForeignId('shared_post_id');
            }
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('site_settings', 'social_posts_enabled')) {
                $cols[] = 'social_posts_enabled';
            }
            if (Schema::hasColumn('site_settings', 'social_image_posts_enabled')) {
                $cols[] = 'social_image_posts_enabled';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
