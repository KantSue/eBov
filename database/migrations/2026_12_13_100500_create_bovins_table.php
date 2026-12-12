<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fiche individuelle d'un animal du troupeau.
 * date_dernier_velage sert au calcul des jours de lactation, variable
 * d'entree du modele de prevision de production.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bovins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('unite_production_id')->constrained('unites_production')->cascadeOnDelete();
            $table->foreignId('mere_id')->nullable()->constrained('bovins')->nullOnDelete();
            $table->string('numero_boucle', 30);
            $table->string('nom', 50)->nullable();
            $table->string('race', 50);
            $table->enum('sexe', ['F', 'M']);
            $table->date('date_naissance');
            $table->enum('statut', [
                'veau',
                'genisse',
                'gestante',
                'en_lactation',
                'tarie',
                'reformee',
                'vendue',
                'morte',
            ]);
            $table->unsignedTinyInteger('rang_lactation')->default(0);
            $table->date('date_dernier_velage')->nullable();
            $table->decimal('prix_acquisition', 12, 2)->nullable();
            $table->timestamps();

            $table->unique(['exploitation_id', 'numero_boucle']);
            $table->index(['exploitation_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bovins');
    }
};
