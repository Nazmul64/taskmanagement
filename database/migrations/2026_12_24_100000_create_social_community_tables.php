<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('social_posts')) {
            Schema::create('social_posts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('content')->nullable();
                $table->string('image')->nullable();
                $table->unsignedInteger('shares_count')->default(0);
                $table->timestamps();
                $table->index(['user_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('social_post_likes')) {
            Schema::create('social_post_likes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained('social_posts')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['post_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('social_post_comments')) {
            Schema::create('social_post_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained('social_posts')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('body');
                $table->timestamps();
                $table->index(['post_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('friendships')) {
            Schema::create('friendships', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
                $table->string('status', 20)->default('pending'); // pending | accepted | declined
                $table->timestamp('accepted_at')->nullable();
                $table->timestamps();
                $table->unique(['sender_id', 'receiver_id']);
                $table->index(['receiver_id', 'status']);
            });
        }

        if (! Schema::hasTable('user_blocks')) {
            Schema::create('user_blocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['blocker_id', 'blocked_id']);
            });
        }

        if (! Schema::hasTable('user_chat_messages')) {
            Schema::create('user_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
                $table->text('message')->nullable();
                $table->string('image')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamps();
                $table->index(['sender_id', 'receiver_id', 'created_at']);
                $table->index(['receiver_id', 'is_read']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_chat_messages');
        Schema::dropIfExists('user_blocks');
        Schema::dropIfExists('friendships');
        Schema::dropIfExists('social_post_comments');
        Schema::dropIfExists('social_post_likes');
        Schema::dropIfExists('social_posts');
    }
};
