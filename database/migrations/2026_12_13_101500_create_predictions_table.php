<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Resultats renvoyes par le service Python d'apprentissage automatique.
 *
 * Trois usages, distingues par le type :
 *  - production      : litres prevus pour un animal a une date donnee ;
 *  - anomalie        : baisse de production jugee anormale ;
 *  - rupture_stock   : date estimee d'epuisement d'un intrant.
 *
 * Laravel ne calcule rien ici : il stocke, horodate et expose. Conserver la
 * version du modele permet de comparer deux versions sur le meme historique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->enum('type', ['production', 'anomalie', 'rupture_stock']);
            $table->foreignId('bovin_id')->nullable()->constrained('bovins')->cascadeOnDelete();
            $table->foreignId('intrant_id')->nullable()->constrained('intrants')->cascadeOnDelete();
            $table->date('date_prevue');
            $table->decimal('valeur_predite', 10, 2)->nullable();  // litres, ou jours restants
            $table->decimal('valeur_observee', 10, 2)->nullable(); // renseignee a posteriori
            $table->boolean('anomalie')->default(false);
            $table->decimal('score', 6, 4)->nullable();            // confiance ou score d'anomalie
            $table->string('version_modele', 30)->nullable();      // ex. production-v1.2
            $table->boolean('traitee')->default(false);            // alerte deja notifiee
            $table->timestamps();

            $table->index(['exploitation_id', 'type', 'date_prevue']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictions');
    }
};
