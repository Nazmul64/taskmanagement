<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('app_name', 120)->default('Task Platform');
            $table->string('website_name', 120)->default('Task Platform');
            $table->string('website_tagline', 160)->default('Web & App Workspace');
            $table->string('website_title', 160)->default('Task Platform — Earn Rewards Completing Daily Tasks');
            $table->string('app_logo')->nullable();
            $table->string('website_logo')->nullable();
            $table->string('website_favicon')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
