<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->enum('type', [
                'deposit',      // Rechargement wallet
                'withdrawal',   // Retrait vers mobile money
                'bet',          // Débit mise
                'win',          // Crédit gain
                'refund',       // Remboursement
                'commission',   // Commission système (audit interne)
            ]);

            // Montant en centimes (toujours positif)
            $table->unsignedBigInteger('amount');

            // Solde avant/après pour audit
            $table->unsignedBigInteger('balance_before');
            $table->unsignedBigInteger('balance_after');

            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled'])
                  ->default('pending');

            // Référence FedaPay
            $table->string('fedapay_id')->nullable()->index();
            $table->string('fedapay_reference')->nullable();

            // Référence interne
            $table->string('reference')->unique();

            // Métadonnées (numéro mobile money pour retrait, etc.)
            $table->json('meta')->nullable();

            $table->string('description')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
