<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Intrant consomme par l'exploitation : aliment, medicament, vaccin,
 * semence ou consommable.
 *
 * quantite_disponible est un solde denormalise, maintenu uniquement par
 * StockService a l'interieur d'une transaction avec verrou pessimiste :
 * c'est lui qui garantit l'absence de stock negatif. Les mouvements de la
 * table mouvements_stock en restent la source de verite auditable.
 *
 * delai_attente_lait_jours porte la contrainte metier du module sanitaire :
 * apres administration, le lait de l'animal est ecarte pendant ce delai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intrants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->string('nom', 150);
            $table->enum('categorie', ['aliment', 'medicament', 'vaccin', 'semence', 'consommable']);
            $table->string('unite', 20);  // kg, L, dose, paillette...
            $table->decimal('quantite_disponible', 12, 2)->default(0);
            $table->decimal('seuil_alerte', 12, 2)->default(0);
            $table->decimal('cout_unitaire_moyen', 12, 2)->default(0);
            $table->unsignedSmallInteger('delai_attente_lait_jours')->nullable();
            $table->timestamps();

            $table->unique(['exploitation_id', 'nom']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intrants');
    }
};
