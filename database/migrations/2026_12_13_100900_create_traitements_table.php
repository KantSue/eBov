<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module specialise : suivi sanitaire du troupeau.
 *
 * Un traitement declenche la contrainte metier du projet : pendant
 * delai_attente_jours apres l'administration, le lait de l'animal est
 * impropre a la livraison et toute production saisie sur cette periode est
 * automatiquement ecartee.
 *
 * Le diagnostic du veterinaire est chiffre en AES-256-GCM, et la ligne est
 * chainee en HMAC-SHA256 pour qu'aucune modification ne passe inapercue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traitements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('bovin_id')->constrained('bovins')->cascadeOnDelete();
            $table->foreignId('campagne_id')->nullable()->constrained('campagnes')->nullOnDelete();
            $table->foreignId('intrant_id')->nullable()->constrained('intrants')->nullOnDelete();  // le medicament
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();        // qui a saisi
            $table->date('date');
            $table->string('motif', 150);
            $table->text('diagnostic')->nullable();   // chiffre AES-256-GCM
            $table->string('dose', 50)->nullable();
            $table->decimal('cout', 12, 2)->default(0);
            $table->unsignedSmallInteger('delai_attente_jours')->default(0);
            $table->date('fin_delai_attente')->nullable();  // date + delai
            // Chaine d'integrite HMAC-SHA256
            $table->char('previous_hash', 64)->nullable();
            $table->char('hash', 64)->nullable();
            $table->timestamps();

            $table->index(['bovin_id', 'fin_delai_attente']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traitements');
    }
};
