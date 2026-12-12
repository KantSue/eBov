<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            // Relation polymorphe : traitement, bovin, livraison...
            $table->string('documentable_type', 100);
            $table->unsignedBigInteger('documentable_id');
            $table->string('nom', 255);
            $table->string('type_mime', 100)->nullable();
            $table->string('chemin_fichier_chiffre', 255);  // fichier stocke chiffre en AES-GCM
            $table->char('empreinte_sha256', 64);
            $table->unsignedBigInteger('taille');           // en octets
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
