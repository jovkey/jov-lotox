<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carousel_items', function (Blueprint $table) {
            $table->id();

            // Contenu
            $table->string('headline');           // Titre accrocheur
            $table->string('highlight_word');     // Mot mis en orange
            $table->text('subtext');              // Description
            $table->string('badge_text', 100);    // Badge ex: "🏆 +2 400 gagnants"
            $table->enum('media_type', ['image', 'video'])->default('image');
            $table->string('media_path')->nullable();   // Chemin du fichier
            $table->string('media_url')->nullable();    // URL publique (storage)

            // Ordre d'affichage (drag & drop)
            $table->unsignedSmallInteger('display_order')->default(0);

            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('admins')->restrictOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carousel_items');
    }
};
