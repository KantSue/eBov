<?php

namespace App\Services;

use App\Models\Production;
use App\Models\RacineMerkle;
use App\Services\Crypto\Chiffrement;
use App\Services\Crypto\GestionCles;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Scelle chaque journee de production.
 *
 * La chaine HMAC protege deja chaque traite. Pourquoi en ajouter une
 * couche ? Parce que la chaine se verifie en relisant toutes les lignes,
 * alors que la racine de Merkle condense une journee entiere en 64
 * caracteres signes. Un controleur de la laiterie n'a besoin que de cette
 * ligne et de la cle publique pour dire si la journee a bouge, sans acceder
 * aux traites une par une.
 *
 * L'arbre a un second interet : prouver qu'une traite precise appartient a
 * la journee scellee ne demande que les quelques empreintes du chemin
 * jusqu'a la racine, et ne revele rien des autres animaux.
 */
class ServiceMerkle
{
    public function __construct(
        private readonly Chiffrement $chiffrement,
        private readonly GestionCles $cles,
    ) {}

    /**
     * Construit et signe la racine du jour pour une exploitation.
     *
     * Les traites sont prises dans l'ordre de leur identifiant : c'est
     * l'ordre d'ecriture, celui-la meme que suit la chaine HMAC, donc le
     * seul qui soit reproductible lors d'une verification ulterieure.
     */
    public function scellerJournee(int $exploitationId, string $date): RacineMerkle
    {
        return DB::transaction(function () use ($exploitationId, $date): RacineMerkle {
            $productions = Production::withoutGlobalScopes()
                ->where('exploitation_id', $exploitationId)
                ->whereDate('date', $date)
                ->orderBy('id')
                ->get();

            $racine = RacineMerkle::withoutGlobalScopes()->updateOrCreate(
                ['exploitation_id' => $exploitationId, 'date' => $date],
                [
                    'racine' => $this->chiffrement->racineMerkle(
                        $productions->pluck('hash')->filter()->values()->all(),
                    ),
                    'nombre_feuilles' => $productions->count(),
                ],
            );

            $racine->forceFill([
                'signature' => $this->chiffrement->signer(
                    $racine->documentASigner(),
                    $this->cles->clePriveeSignature($exploitationId),
                ),
            ])->save();

            // Les traites portent desormais la racine qui les scelle : on
            // peut remonter d'une traite au sceau de sa journee.
            Production::withoutGlobalScopes()
                ->whereIn('id', $productions->pluck('id'))
                ->update(['racine_merkle_id' => $racine->id]);

            return $racine;
        });
    }

    /**
     * Recalcule la racine d'une journee et la compare a celle qui fut
     * signee. Un ecart signifie qu'au moins une traite a ete ajoutee,
     * retiree ou modifiee depuis le scellement.
     *
     * @return array{scellee: bool, racine_valide: bool, signature_valide: bool, feuilles_attendues: int, feuilles_trouvees: int}
     */
    public function verifierJournee(int $exploitationId, string $date): array
    {
        $racine = RacineMerkle::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->whereDate('date', $date)
            ->first();

        if ($racine === null) {
            return [
                'scellee' => false,
                'racine_valide' => false,
                'signature_valide' => false,
                'feuilles_attendues' => 0,
                'feuilles_trouvees' => 0,
            ];
        }

        $empreintes = Production::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->whereDate('date', $date)
            ->orderBy('id')
            ->pluck('hash')
            ->filter()
            ->values()
            ->all();

        return [
            'scellee' => true,
            'racine_valide' => hash_equals($racine->racine, $this->chiffrement->racineMerkle($empreintes)),
            'signature_valide' => $racine->signature !== null && $this->chiffrement->verifier(
                $racine->documentASigner(),
                $racine->signature,
                $this->cles->clePubliqueSignature($exploitationId),
            ),
            'feuilles_attendues' => $racine->nombre_feuilles,
            'feuilles_trouvees' => count($empreintes),
        ];
    }

    /**
     * Date de la derniere journee complete : on scelle la veille, jamais le
     * jour meme, sinon la traite du soir arriverait apres le sceau.
     */
    public function derniereJourneeScellable(): string
    {
        return Carbon::yesterday()->toDateString();
    }
}
