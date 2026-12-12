<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lignes_ration', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('ration_id')->constrained('rations')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();  // l'aliment
            $table->decimal('quantite_par_jour', 8, 2);  // par animal
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_ration');
    }
};
