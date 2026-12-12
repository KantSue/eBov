<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('velages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('bovin_id')->constrained('bovins')->cascadeOnDelete();  // la mere
            $table->date('date');
            $table->enum('difficulte', ['facile', 'assiste', 'difficile'])->nullable();
            $table->unsignedTinyInteger('nombre_veaux')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('velages');
    }
};
