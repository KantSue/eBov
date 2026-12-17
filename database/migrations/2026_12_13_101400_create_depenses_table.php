<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('depenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('campagne_id')->nullable()->constrained('campagnes')->nullOnDelete();
            $table->foreignId('activite_id')->nullable()->constrained('activites')->nullOnDelete();
            $table->foreignId('traitement_id')->nullable()->constrained('traitements')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('categorie', [
                'alimentation',
                'veterinaire',
                'main_doeuvre',
                'energie',
                'materiel',
                'transport',
                'autre',
            ]);
            $table->date('date');
            $table->decimal('montant', 14, 2);
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->index(['exploitation_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('depenses');
    }
};
