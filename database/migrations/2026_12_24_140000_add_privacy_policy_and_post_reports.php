<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('site_settings', 'privacy_policy')) {
                $table->longText('privacy_policy')->nullable()->after('social_image_posts_enabled');
            }
            if (! Schema::hasColumn('site_settings', 'terms_of_service')) {
                $table->longText('terms_of_service')->nullable()->after('privacy_policy');
            }
        });

        if (! Schema::hasTable('social_post_reports')) {
            Schema::create('social_post_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained('social_posts')->cascadeOnDelete();
                $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
                $table->string('reason', 120);
                $table->text('details')->nullable();
                $table->string('status', 20)->default('pending'); // pending | reviewed | dismissed
                $table->timestamps();
                $table->index(['post_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('social_post_reports');

        Schema::table('site_settings', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('site_settings', 'privacy_policy')) {
                $cols[] = 'privacy_policy';
            }
            if (Schema::hasColumn('site_settings', 'terms_of_service')) {
                $cols[] = 'terms_of_service';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
