<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('numero', 30);
            $table->date('date');
            $table->decimal('montant_total', 14, 2);
            $table->enum('statut', [
                'brouillon',
                'emise',
                'payee_partiellement',
                'payee',
                'annulee',
            ])->default('brouillon');
            $table->text('signature')->nullable();      // RSA-PSS, nulle tant que brouillon
            $table->string('chemin_pdf', 255)->nullable();
            $table->timestamps();

            $table->unique(['exploitation_id', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factures');
    }
};
