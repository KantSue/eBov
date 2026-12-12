<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyses_qualite', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('livraison_id')
                ->unique()
                ->constrained('livraisons')
                ->cascadeOnDelete();
            $table->decimal('taux_matiere_grasse', 4, 2)->nullable();
            $table->decimal('taux_proteine', 4, 2)->nullable();
            $table->unsignedInteger('cellules')->nullable();  // milliers de cellules/mL
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analyses_qualite');
    }
};
