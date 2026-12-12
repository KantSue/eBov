<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->enum('type', ['production', 'anomalie', 'rupture_stock']);
            $table->foreignId('bovin_id')->nullable()->constrained('bovins')->cascadeOnDelete();
            $table->foreignId('article_id')->nullable()->constrained('articles')->cascadeOnDelete();
            $table->date('date_prevue');
            $table->decimal('valeur_predite', 10, 2)->nullable();
            $table->boolean('anomalie')->default(false);
            $table->decimal('score', 5, 4)->nullable();      // confiance ou score d'anomalie
            $table->string('version_modele', 20)->nullable(); // ex. prod-v1.2
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictions');
    }
};
