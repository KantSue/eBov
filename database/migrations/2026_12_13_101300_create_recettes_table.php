<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recettes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('campagne_id')->nullable()->constrained('campagnes')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('bovin_id')->nullable()->constrained('bovins')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['lait', 'animal', 'fumier', 'autre']);
            $table->date('date');
            $table->decimal('quantite', 10, 2)->nullable();
            $table->decimal('prix_unitaire', 12, 2)->nullable();
            $table->decimal('montant', 14, 2);
            $table->enum('statut', ['brouillon', 'emise', 'payee', 'annulee'])->default('brouillon');
            $table->enum('mode_paiement', ['especes', 'mobile_money', 'virement', 'cheque'])->nullable();
            $table->text('reference_paiement')->nullable();
            $table->char('qr_code', 32)->nullable()->unique();
            $table->text('signature')->nullable();

            $table->char('previous_hash', 64)->nullable();
            $table->char('hash', 64)->nullable();
            $table->timestamps();

            $table->index(['exploitation_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recettes');
    }
};
