<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Production laitiere : une traite du matin ou du soir pour un animal.
 *
 * C'est la table la plus sensible du projet, celle que l'on aurait interet
 * a falsifier. Elle est donc chainee en HMAC-SHA256 puis scellee chaque
 * jour par une racine de Merkle signee.
 *
 * lait_ecarte est positionne automatiquement quand l'animal est sous delai
 * d'attente a cause d'un traitement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('campagne_id')->constrained('campagnes')->cascadeOnDelete();
            $table->foreignId('bovin_id')->constrained('bovins')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();  // le trayeur
            $table->foreignId('racine_merkle_id')                                           // rempli le lendemain
                ->nullable()
                ->constrained('racines_merkle')
                ->nullOnDelete();
            $table->date('date');
            $table->enum('moment', ['matin', 'soir']);
            $table->decimal('litres', 6, 2);
            $table->boolean('lait_ecarte')->default(false);
            $table->string('motif_ecart', 150)->nullable();
            // Qualite mesuree au bidon, utile au modele de detection d'anomalie
            $table->decimal('taux_matiere_grasse', 4, 2)->nullable();
            $table->decimal('taux_proteine', 4, 2)->nullable();
            // Chaine d'integrite HMAC-SHA256
            $table->char('previous_hash', 64)->nullable();
            $table->char('hash', 64)->nullable();
            $table->timestamps();

            // Une seule traite du matin et une seule du soir par animal
            $table->unique(['bovin_id', 'date', 'moment']);
            $table->index(['exploitation_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productions');
    }
};
