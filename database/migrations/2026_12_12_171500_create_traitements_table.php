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
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();  // le medicament
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();        // qui a saisi
            $table->date('date');
            $table->text('diagnostic')->nullable();   // chiffre AES-256-GCM
            $table->string('dose', 50)->nullable();
            $table->unsignedSmallInteger('delai_attente_jours')->default(0);
            $table->date('fin_delai_attente')->nullable();  // date + delai
            // Chaine d'integrite HMAC
            $table->char('previous_hash', 64)->nullable();
            $table->char('hash', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traitements');
    }
};
