<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Acheteurs du lait et des animaux : laiteries, collecteurs, particuliers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->string('nom', 150);
            $table->enum('type', ['laiterie', 'collecteur', 'particulier', 'autre']);
            $table->text('telephone')->nullable();  // chiffre AES-256-GCM
            $table->string('adresse', 255)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
