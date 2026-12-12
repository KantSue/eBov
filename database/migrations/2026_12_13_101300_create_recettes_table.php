<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Recette de l'exploitation : vente de lait, vente d'animal ou autre.
 *
 * Une vente de lait fait office de bon de livraison : elle porte les
 * litres, le prix au litre, un jeton qr_code public et une signature
 * RSA-PSS. La laiterie scanne le QR, appelle la route publique de
 * verification et controle la signature avec la cle publique de
 * l'exploitation : elle sait ainsi que le bon est authentique et n'a pas
 * ete retouche. La ligne est en plus chainee en HMAC.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recettes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('campagne_id')->nullable()->constrained('campagnes')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('bovin_id')->nullable()->constrained('bovins')->nullOnDelete();  // vente d'animal
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['lait', 'animal', 'fumier', 'autre']);
            $table->date('date');
            $table->decimal('quantite', 10, 2)->nullable();   // litres pour le lait, 1 pour un animal
            $table->decimal('prix_unitaire', 12, 2)->nullable();
            $table->decimal('montant', 14, 2);
            $table->enum('statut', ['brouillon', 'emise', 'payee', 'annulee'])->default('brouillon');
            $table->enum('mode_paiement', ['especes', 'mobile_money', 'virement', 'cheque'])->nullable();
            $table->text('reference_paiement')->nullable();   // chiffre AES-256-GCM
            $table->char('qr_code', 32)->nullable()->unique(); // jeton de verification public
            $table->text('signature')->nullable();            // RSA-PSS en base64
            // Chaine d'integrite HMAC-SHA256
            $table->char('previous_hash', 64)->nullable();
            $table->char('hash', 64)->nullable();
            $table->timestamps();

            $table->index(['exploitation_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recettes');
    }
};
