<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scellement quotidien de la production.
 *
 * Chaque nuit, un job construit un arbre de Merkle sur les empreintes des
 * productions du jour, puis signe la racine avec la cle privee RSA de
 * l'exploitation (RSA-PSS). Une ligne modifiee apres coup invalide la
 * racine, et la signature empeche de recalculer une racine de complaisance.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('racines_merkle', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->date('date');
            $table->char('racine', 64);                   // racine de l'arbre de Merkle
            $table->unsignedInteger('nombre_feuilles');   // productions incluses
            $table->text('signature')->nullable();        // RSA-PSS en base64
            $table->timestamps();

            $table->unique(['exploitation_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('racines_merkle');
    }
};
