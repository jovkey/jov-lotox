<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Soldes en centimes (entiers pour éviter les erreurs float)
            // Exemple : 10 000 FCFA = 1_000_000 centimes
            $table->unsignedBigInteger('balance')->default(0);          // Solde disponible
            $table->unsignedBigInteger('locked_balance')->default(0);   // Mise en cours de tirage
            $table->unsignedBigInteger('total_deposited')->default(0);  // Total rechargé
            $table->unsignedBigInteger('total_withdrawn')->default(0);  // Total retiré
            $table->unsignedBigInteger('total_won')->default(0);        // Total gagné

            $table->string('currency', 5)->default('XOF'); // FCFA

            $table->timestamps();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
