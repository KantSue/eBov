<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trace de tous les mouvements de stock d'un intrant.
 *
 * quantite_apres fige le solde au moment du mouvement : il rend la ligne
 * auto-portante lors d'un audit et permet de rejouer l'historique sans
 * dependre de l'ordre de lecture.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mouvements_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('intrant_id')->constrained('intrants')->cascadeOnDelete();
            $table->foreignId('campagne_id')->nullable()->constrained('campagnes')->nullOnDelete();
            $table->foreignId('activite_id')->nullable()->constrained('activites')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['initial', 'entree', 'sortie', 'consommation', 'ajustement']);
            $table->decimal('quantite', 12, 2);              // toujours positive, le type donne le sens
            $table->decimal('quantite_apres', 12, 2);        // solde apres application du mouvement
            $table->decimal('cout_unitaire', 12, 2)->nullable();
            $table->date('date');
            $table->date('date_peremption')->nullable();
            $table->string('motif', 255)->nullable();
            $table->timestamps();

            $table->index(['intrant_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvements_stock');
    }
};
