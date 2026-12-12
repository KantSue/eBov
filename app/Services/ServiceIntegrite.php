<?php

namespace App\Services;

use App\Models\JournalAudit;
use App\Models\Production;
use App\Models\Recette;
use App\Models\Traitement;
use Illuminate\Database\Eloquent\Model;

/**
 * Controle a posteriori des chaines d'integrite.
 *
 * Le chainage ne sert a rien si personne ne le verifie : ce service est
 * donc la contrepartie indispensable du trait ChaineHmac. Il repond a une
 * question simple, celle que poserait un controleur ou un acheteur :
 * « ces donnees sont-elles bien celles qui ont ete saisies ? »
 *
 * Deux defauts sont distingues, parce qu'ils ne racontent pas la meme
 * histoire :
 *  - une empreinte incoherente signale une ligne modifiee ;
 *  - un maillon rompu signale une ligne supprimee ou inseree.
 */
class ServiceIntegrite
{
    /** Tables chainees, par nom lisible. */
    public const CHAINES = [
        'productions' => Production::class,
        'traitements' => Traitement::class,
        'recettes' => Recette::class,
        'journal_audit' => JournalAudit::class,
    ];

    /**
     * Verifie une chaine entiere pour une exploitation.
     *
     * @param  class-string<Model>  $modele
     * @return array{total: int, intacte: bool, lignes_modifiees: list<int>, maillons_rompus: list<int>}
     */
    public function verifierChaine(string $modele, int $exploitationId): array
    {
        $lignes = $modele::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->orderBy('id')
            ->get();

        $modifiees = [];
        $rompus = [];
        $attendue = null;

        foreach ($lignes as $ligne) {
            // Le maillon : l'empreinte precedente enregistree doit etre
            // celle de la ligne qui precede reellement.
            if ($ligne->previous_hash !== $attendue) {
                $rompus[] = $ligne->id;
            }

            if (! $ligne->empreinteEstCoherente()) {
                $modifiees[] = $ligne->id;
            }

            $attendue = $ligne->hash;
        }

        return [
            'total' => $lignes->count(),
            'intacte' => $modifiees === [] && $rompus === [],
            'lignes_modifiees' => $modifiees,
            'maillons_rompus' => $rompus,
        ];
    }

    /**
     * Verifie toutes les chaines d'une exploitation.
     *
     * @return array<string, array{total: int, intacte: bool, lignes_modifiees: list<int>, maillons_rompus: list<int>}>
     */
    public function verifierToutesLesChaines(int $exploitationId): array
    {
        $rapport = [];

        foreach (self::CHAINES as $nom => $modele) {
            $rapport[$nom] = $this->verifierChaine($modele, $exploitationId);
        }

        return $rapport;
    }

    /**
     * Resume d'une exploitation : vrai seulement si toutes les chaines sont
     * intactes. C'est l'indicateur affiche sur le tableau de bord.
     *
     * @param  array<string, array{intacte: bool}>  $rapport
     */
    public function toutEstIntact(array $rapport): bool
    {
        foreach ($rapport as $chaine) {
            if (! $chaine['intacte']) {
                return false;
            }
        }

        return true;
    }
}
