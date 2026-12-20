<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('site_settings', 'telegram_bot_token')) {
                $table->string('telegram_bot_token', 255)->nullable()->after('usdt_to_bdt_rate');
            }
            if (! Schema::hasColumn('site_settings', 'telegram_chat_id')) {
                $table->string('telegram_chat_id', 100)->nullable()->after('telegram_bot_token');
            }
            if (! Schema::hasColumn('site_settings', 'telegram_notify_enabled')) {
                $table->boolean('telegram_notify_enabled')->default(false)->after('telegram_chat_id');
            }
        });

        if (! Schema::hasTable('support_channels')) {
            Schema::create('support_channels', function (Blueprint $table) {
                $table->id();
                $table->string('platform', 40)->default('telegram'); // telegram, whatsapp, facebook, email, phone, other
                $table->string('label', 120);
                $table->string('handle_or_number', 160)->nullable();
                $table->string('url', 500);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('display_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('support_messages')) {
            Schema::create('support_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('sender_role', 20)->default('user'); // user, admin
                $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('message')->nullable();
                $table->string('image', 255)->nullable(); // stored inside public/uploads/livechat/
                $table->boolean('is_read_by_admin')->default(false);
                $table->boolean('is_read_by_user')->default(false);
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_channels');

        Schema::table('site_settings', function (Blueprint $table) {
            $cols = array_filter(
                ['telegram_bot_token', 'telegram_chat_id', 'telegram_notify_enabled'],
                fn ($c) => Schema::hasColumn('site_settings', $c)
            );
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
