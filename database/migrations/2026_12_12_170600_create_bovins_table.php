<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bovins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('ferme_id')->constrained('fermes')->cascadeOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('lots')->nullOnDelete();
            $table->foreignId('mere_id')->nullable()->constrained('bovins')->nullOnDelete();
            $table->string('numero_boucle', 30);
            $table->string('nom', 50)->nullable();
            $table->string('race', 50);
            $table->enum('sexe', ['F', 'M']);
            $table->date('date_naissance');
            $table->enum('statut', [
                'veau',
                'genisse',
                'gestante',
                'en_lactation',
                'tarie',
                'reformee',
                'vendue',
                'morte',
            ]);
            $table->unsignedTinyInteger('rang_lactation')->default(0);
            $table->timestamps();

            $table->unique(['exploitation_id', 'numero_boucle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bovins');
    }
};
