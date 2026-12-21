<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traitements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('bovin_id')->constrained('bovins')->cascadeOnDelete();
            $table->foreignId('campagne_id')->nullable()->constrained('campagnes')->nullOnDelete();
            $table->foreignId('intrant_id')->nullable()->constrained('intrants')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date');
            $table->string('motif', 150);
            $table->text('diagnostic')->nullable();
            $table->string('dose', 50)->nullable();
            $table->decimal('cout', 12, 2)->default(0);
            $table->unsignedSmallInteger('delai_attente_jours')->default(0);
            $table->date('fin_delai_attente')->nullable();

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
