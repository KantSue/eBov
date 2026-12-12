<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unite de production : en elevage bovin il s'agit d'une etable,
 * d'un paturage, d'une nurserie ou d'une salle de traite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unites_production', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('nom', 100);
            $table->enum('type', ['etable', 'paturage', 'nurserie', 'salle_traite', 'autre']);
            $table->unsignedInteger('capacite')->nullable();      // nombre de tetes
            $table->decimal('superficie_ha', 8, 2)->nullable();   // utile pour un paturage
            $table->string('localisation', 255)->nullable();
            $table->enum('etat', ['active', 'maintenance', 'inactive'])->default('active');
            $table->date('date_creation');
            $table->timestamps();

            $table->unique(['exploitation_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unites_production');
    }
};
