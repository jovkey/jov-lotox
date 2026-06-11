<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crash_games', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->enum('status', ['waiting', 'running', 'crashed'])->default('waiting');
            $table->decimal('crash_point', 10, 2)->nullable();
            $table->decimal('current_multiplier', 10, 2)->default(1.00);
            $table->string('seed_hash', 64)->nullable(); // SHA256 hash revealed before round
            $table->string('seed', 64)->nullable();       // Seed revealed after crash
            $table->decimal('redistribution_pool', 14, 2)->default(0); // 25% cagnotte loterie
            $table->decimal('total_bet_amount', 14, 2)->default(0);
            $table->decimal('total_payout', 14, 2)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('crashed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('crash_bets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crash_game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->decimal('cashout_multiplier', 10, 2)->nullable(); // null = not cashed out (lost)
            $table->decimal('payout', 14, 2)->default(0);
            $table->enum('status', ['active', 'won', 'lost'])->default('active');
            $table->decimal('auto_cashout', 10, 2)->nullable(); // auto cashout target, optional
            $table->timestamps();

            $table->unique(['crash_game_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crash_bets');
        Schema::dropIfExists('crash_games');
    }
};
