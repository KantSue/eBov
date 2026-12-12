<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnostics_gestation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('insemination_id')     // 0 ou 1 diagnostic par insemination
                ->unique()
                ->constrained('inseminations')
                ->cascadeOnDelete();
            $table->date('date');
            $table->boolean('resultat');             // gestante ou non
            $table->date('date_velage_prevue')->nullable();  // date + ~283 jours
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnostics_gestation');
    }
};
