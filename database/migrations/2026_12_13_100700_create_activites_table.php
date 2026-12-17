<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('campagne_id')->constrained('campagnes')->cascadeOnDelete();
            $table->foreignId('bovin_id')->nullable()->constrained('bovins')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', [
                'alimentation',
                'vaccination',
                'chaleur',
                'insemination',
                'diagnostic_gestation',
                'velage',
                'tarissement',
                'pesee',
                'nettoyage',
                'entretien',
                'autre',
            ]);
            $table->date('date');
            $table->text('description')->nullable();
            $table->decimal('valeur_numerique', 10, 2)->nullable();
            $table->decimal('cout', 12, 2)->default(0);
            $table->timestamps();

            $table->index(['exploitation_id', 'type', 'date']);
            $table->index(['campagne_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activites');
    }
};
