<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            // Identité
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('country')->default('Togo');
            $table->string('country_code', 5)->default('TG'); // code ISO ex: TG, CI, SN

            // Statut du compte
            $table->enum('account_type', ['real', 'virtual'])->default('real');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_banned')->default(false);
            $table->string('ban_reason')->nullable();

            // Auth
            $table->string('fcm_token')->nullable();
            $table->string('remember_token', 100)->nullable();

            // Méta
            $table->string('referral_code', 10)->nullable()->unique();
            $table->unsignedBigInteger('referred_by')->nullable();
            $table->json('profile_meta')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('email');
            $table->index('country');
            $table->index('account_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
