<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campagne ou cycle de production : periode de suivi rattachee a une unite
 * de production, par exemple « Lactation etable Nord 2026 ».
 * Elle sert de perimetre de comparaison pour les resultats et les couts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campagnes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('unite_production_id')->constrained('unites_production')->cascadeOnDelete();
            $table->string('nom', 150);
            $table->enum('type_production', ['lait', 'viande', 'mixte'])->default('lait');
            $table->date('date_debut');
            $table->date('date_fin_prevue');
            $table->date('date_fin_reelle')->nullable();
            $table->enum('statut', ['planifiee', 'en_cours', 'cloturee', 'annulee'])->default('planifiee');
            $table->decimal('objectif_litres', 12, 2)->nullable();
            $table->timestamps();

            $table->index(['exploitation_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campagnes');
    }
};
