<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('derby_races', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->enum('status', ['betting', 'running', 'finished'])->default('betting');
            // Horse winner: green=0, yellow=1, red=2, black=3
            $table->tinyInteger('winner_horse')->nullable();
            $table->decimal('total_pool', 14, 2)->default(0);
            $table->decimal('green_pool', 14, 2)->default(0);
            $table->decimal('yellow_pool', 14, 2)->default(0);
            $table->decimal('red_pool', 14, 2)->default(0);
            $table->decimal('black_pool', 14, 2)->default(0);
            $table->decimal('winner_odds', 10, 2)->nullable();
            $table->decimal('redistribution_pool', 14, 2)->default(0);
            $table->decimal('total_payout', 14, 2)->default(0);
            $table->timestamp('betting_ends_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('derby_bets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('derby_race_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('horse'); // 0=green,1=yellow,2=red,3=black
            $table->decimal('amount', 14, 2);
            $table->decimal('odds_at_bet', 10, 2)->default(0); // odds when bet was placed
            $table->decimal('payout', 14, 2)->default(0);
            $table->enum('status', ['pending', 'won', 'lost'])->default('pending');
            $table->timestamps();

            $table->unique(['derby_race_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('derby_bets');
        Schema::dropIfExists('derby_races');
    }
};
