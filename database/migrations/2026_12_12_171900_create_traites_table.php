<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('bovin_id')->constrained('bovins')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();  // le trayeur
            $table->foreignId('racine_merkle_id')                                            // rempli le lendemain
                ->nullable()
                ->constrained('racines_merkle')
                ->nullOnDelete();
            $table->date('date');
            $table->enum('moment', ['matin', 'soir']);
            $table->decimal('litres', 5, 2);
            $table->boolean('lait_ecarte')->default(false);  // vache sous delai d'attente
            // Chaine d'integrite HMAC
            $table->char('previous_hash', 64)->nullable();
            $table->char('hash', 64)->nullable();
            $table->timestamps();

            // Une seule traite du matin et une seule du soir par animal
            $table->unique(['bovin_id', 'date', 'moment']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traites');
    }
};
