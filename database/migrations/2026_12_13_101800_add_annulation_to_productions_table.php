<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Annulation d'une traite, enregistree a cote de la ligne et non dedans.
 *
 * Une traite est scellee dans une chaine d'empreintes : ses litres, sa
 * date et son indicateur de lait ecarte ne peuvent plus bouger. Mais une
 * erreur de saisie doit pouvoir etre corrigee, sinon le registre devient
 * une prison plutot qu'une preuve.
 *
 * La solution est d'ajouter un fait au lieu d'en modifier un : la ligne
 * fautive reste telle quelle, et deux colonnes hors empreinte disent
 * qu'elle a ete annulee, quand et par qui. Les totaux collectables
 * l'excluent, la chaine reste verifiable, et l'annulation elle-meme est
 * tracee dans le journal d'audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productions', function (Blueprint $table): void {
            $table->timestamp('annulee_le')->nullable()->after('motif_ecart');
            $table->foreignId('annulee_par')->nullable()->after('annulee_le')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('productions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('annulee_par');
            $table->dropColumn('annulee_le');
        });
    }
};
