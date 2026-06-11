<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table des 20 profils AFFICHÉS publiquement (10 réels + 10 virtuels)
        Schema::create('draw_winners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draw_id')->constrained()->cascadeOnDelete();

            // Peut être NULL pour les profils virtuels
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bet_id')->nullable()->constrained()->nullOnDelete();

            // Type (JAMAIS exposé côté client via API publique)
            $table->enum('winner_type', ['real', 'virtual']);

            // Position dans l'animation de la roue (1–20)
            $table->unsignedTinyInteger('display_position');

            // Nom affiché publiquement (masqué partiellement)
            $table->string('display_name', 50);    // ex: "Kofi A."
            $table->string('display_phone', 15);   // ex: "+228 90** **78"
            $table->string('country_flag', 10);    // ex: "🇹🇬"

            // Montant gagné (0 pour virtuels)
            $table->unsignedBigInteger('amount_won')->default(0);

            // Statut du paiement
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'skipped'])
                  ->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->string('fedapay_transaction_id')->nullable();

            $table->timestamps();
            $table->index(['draw_id', 'winner_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draw_winners');
    }
};
