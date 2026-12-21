<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parts_alimentation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('activite_id')->constrained('activites')->cascadeOnDelete();
            $table->foreignId('bovin_id')->constrained('bovins')->cascadeOnDelete();
            $table->foreignId('campagne_id')->constrained('campagnes')->cascadeOnDelete();
            $table->foreignId('intrant_id')->nullable()->constrained('intrants')->nullOnDelete();
            $table->date('date');
            $table->decimal('quantite', 10, 2)->nullable();
            $table->decimal('cout', 12, 2)->default(0);
            $table->timestamps();

            $table->index(['exploitation_id', 'bovin_id', 'date']);
            $table->index(['campagne_id', 'bovin_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parts_alimentation');
    }
};
