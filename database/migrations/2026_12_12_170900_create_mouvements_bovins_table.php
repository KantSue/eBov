<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mouvements_bovins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('bovin_id')->constrained('bovins')->cascadeOnDelete();
            $table->enum('type', ['achat', 'naissance', 'vente', 'reforme', 'mort', 'transfert']);
            $table->date('date');
            $table->string('motif', 255)->nullable();
            $table->decimal('montant', 12, 2)->nullable();  // achat ou vente, en ariary
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvements_bovins');
    }
};
