<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('livraisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('ferme_id')->constrained('fermes')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('facture_id')->nullable()->constrained('factures')->nullOnDelete();
            $table->date('date');
            $table->decimal('litres', 8, 2);
            $table->decimal('prix_litre', 10, 2);
            $table->char('qr_code', 32)->unique();   // jeton de verification public
            $table->text('signature')->nullable();   // RSA-PSS
            // Chaine d'integrite HMAC
            $table->char('previous_hash', 64)->nullable();
            $table->char('hash', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('livraisons');
    }
};
