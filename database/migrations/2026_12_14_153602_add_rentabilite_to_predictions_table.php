<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quatrieme usage du service de prevision : la rentabilite par animal.
 *
 * Deux changements.
 *
 * Le type accepte une valeur de plus. Les trois premiers usages repondaient
 * par un nombre — des litres, des jours restants — que valeur_predite
 * suffisait a porter. La rentabilite, elle, ne s'enonce pas par un seul
 * chiffre : une marge sans son motif ne dit pas a l'eleveur s'il doit
 * soigner la bete, la tarir ou la reformer, et une alerte qu'on ne
 * comprend pas est une alerte qu'on cesse de lire.
 *
 * D'ou la colonne detail, qui garde la reponse complete du service : marge,
 * efficacite rapportee au stade de lactation, segment du troupeau, rang et
 * motif. Elle est ouverte aux autres types, qui pourront y ranger ce que
 * leurs colonnes numeriques ne savent pas dire.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('predictions', function (Blueprint $table): void {
            $table->enum('type', ['production', 'anomalie', 'rupture_stock', 'rentabilite'])->change();
            $table->json('detail')->nullable()->after('version_modele');
        });
    }

    public function down(): void
    {
        Schema::table('predictions', function (Blueprint $table): void {
            $table->dropColumn('detail');
            $table->enum('type', ['production', 'anomalie', 'rupture_stock'])->change();
        });
    }
};
