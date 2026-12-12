<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->string('nom', 150);
            $table->enum('categorie', ['aliment', 'medicament', 'vaccin', 'semence', 'autre']);
            $table->string('unite', 20)->nullable();  // kg, L, dose, paillette...
            $table->decimal('seuil_alerte', 10, 2)->default(0);
            $table->unsignedSmallInteger('delai_attente_lait_jours')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
