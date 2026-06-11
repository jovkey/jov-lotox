<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('draw_id')->constrained()->cascadeOnDelete();

            // Montant de la mise en centimes
            $table->unsignedBigInteger('amount');

            $table->enum('status', [
                'pending',   // Mise prise, tirage pas encore
                'won',       // Gagnant réel → gain versé
                'lost',      // Non sélectionné
                'refunded',  // Remboursé (annulation tirage)
            ])->default('pending');

            // Numéro de ticket unique affiché à l'utilisateur
            $table->string('ticket_number', 20)->unique();

            $table->timestamps();

            // Index pour perf lors du tirage
            $table->index(['draw_id', 'status']);
            $table->index(['user_id', 'draw_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bets');
    }
};
