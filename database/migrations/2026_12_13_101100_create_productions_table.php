<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('campagne_id')->constrained('campagnes')->cascadeOnDelete();
            $table->foreignId('bovin_id')->constrained('bovins')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('racine_merkle_id')
                ->nullable()
                ->constrained('racines_merkle')
                ->nullOnDelete();
            $table->date('date');
            $table->enum('moment', ['matin', 'soir']);
            $table->decimal('litres', 6, 2);
            $table->boolean('lait_ecarte')->default(false);
            $table->string('motif_ecart', 150)->nullable();
            $table->decimal('taux_matiere_grasse', 4, 2)->nullable();
            $table->decimal('taux_proteine', 4, 2)->nullable();

            $table->char('previous_hash', 64)->nullable();
            $table->char('hash', 64)->nullable();
            $table->timestamps();

            $table->unique(['bovin_id', 'date', 'moment']);
            $table->index(['exploitation_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productions');
    }
};
