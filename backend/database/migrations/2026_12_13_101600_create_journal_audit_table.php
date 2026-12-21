<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_audit', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exploitation_id')->nullable()->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('action', [
                'creation',
                'modification',
                'suppression',
                'connexion',
                'deconnexion',
                'acces_refuse',
            ]);
            $table->string('entite_type', 100)->nullable();
            $table->unsignedBigInteger('entite_id')->nullable();
            $table->json('anciennes_valeurs')->nullable();
            $table->json('nouvelles_valeurs')->nullable();
            $table->string('adresse_ip', 45)->nullable();

            $table->char('previous_hash', 64)->nullable();
            $table->char('hash', 64)->nullable();
            $table->timestamps();

            $table->index(['entite_type', 'entite_id']);
            $table->index(['exploitation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_audit');
    }
};
