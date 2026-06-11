<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draws', function (Blueprint $table) {
            $table->id();

            $table->date('draw_date')->unique();

            // Montants (en centimes)
            $table->unsignedBigInteger('total_pool')->default(0);       // Cagnotte totale
            $table->unsignedBigInteger('commission_amount')->default(0);// 25% commission
            $table->unsignedBigInteger('winning_pool')->default(0);     // 75% cagnotte gagnante
            $table->unsignedBigInteger('unit_gain')->default(0);        // Gain unitaire (÷10)

            // Taux de commission appliqué (permet variation future)
            $table->decimal('commission_rate', 5, 4)->default(0.2500);

            $table->enum('status', [
                'open',       // Mises acceptées
                'announced',  // Gain unitaire annoncé (17h00)
                'drawing',    // Tirage en cours (20h00)
                'closed',     // Tirage terminé, gains versés
            ])->default('open');

            // Statistiques
            $table->unsignedInteger('total_bets_count')->default(0);    // Nombre de mises
            $table->unsignedInteger('participants_count')->default(0);  // Participants uniques

            // Timestamps des événements clés
            $table->timestamp('announced_at')->nullable();
            $table->timestamp('drawn_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            // Hash de vérification (transparence cryptographique)
            $table->string('draw_seed')->nullable(); // Graine aléatoire publique
            $table->string('draw_hash')->nullable(); // Hash SHA-256 du résultat

            $table->timestamps();
            $table->index(['draw_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draws');
    }
};
