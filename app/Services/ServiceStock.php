<?php

namespace App\Services;

use App\Events\StockCritique;
use App\Exceptions\StockInsuffisant;
use App\Models\Intrant;
use App\Models\MouvementStock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Seul point d'entree autorise pour modifier un stock.
 *
 * Deux regles y sont tenues, et elles expliquent toute la structure du
 * service :
 *
 * 1. Un stock ne devient jamais negatif. La verification et l'ecriture ont
 *    lieu dans la meme transaction, sur une ligne verrouillee par
 *    lockForUpdate(). Sans ce verrou, deux utilisateurs qui servent au meme
 *    instant les cinq derniers sacs liraient tous deux « 5 disponibles »,
 *    passeraient tous deux le controle, et le stock finirait a -5. Avec le
 *    verrou, la seconde transaction attend la premiere, relit 0, et echoue
 *    proprement.
 *
 * 2. Tout mouvement laisse une trace. La quantite disponible n'est qu'un
 *    solde de confort ; la verite est dans mouvements_stock, et chaque ligne
 *    y fige le solde obtenu.
 */
class ServiceStock
{
    public function __construct(private readonly ServiceAudit $audit) {}

    /**
     * Entree en stock : achat, livraison, retour.
     *
     * @param  array<string, mixed>  $options
     */
    public function entrer(Intrant $intrant, float $quantite, array $options = []): MouvementStock
    {
        return $this->enregistrer($intrant, 'entree', $quantite, $options);
    }

    /**
     * Consommation liee a une operation technique ou a un soin.
     *
     * @param  array<string, mixed>  $options
     */
    public function consommer(Intrant $intrant, float $quantite, array $options = []): MouvementStock
    {
        return $this->enregistrer($intrant, 'consommation', $quantite, $options);
    }

    /**
     * Sortie sans consommation interne : vente, perte, peremption.
     *
     * @param  array<string, mixed>  $options
     */
    public function sortir(Intrant $intrant, float $quantite, array $options = []): MouvementStock
    {
        return $this->enregistrer($intrant, 'sortie', $quantite, $options);
    }

    /**
     * Correction apres inventaire : on fixe le stock reel constate.
     * Le mouvement enregistre l'ecart, pas la nouvelle valeur, pour qu'un
     * audit retrouve la quantite perdue ou retrouvee.
     */
    public function ajuster(Intrant $intrant, float $quantiteReelle, string $motif): MouvementStock
    {
        return DB::transaction(function () use ($intrant, $quantiteReelle, $motif): MouvementStock {
            $verrouille = $this->verrouiller($intrant);
            $ecart = $quantiteReelle - (float) $verrouille->quantite_disponible;

            $mouvement = $this->ecrire($verrouille, 'ajustement', abs($ecart), $quantiteReelle, [
                'motif' => $motif.sprintf(' (ecart de %+.2f)', $ecart),
            ]);

            $verrouille->update(['quantite_disponible' => $quantiteReelle]);

            $this->audit->journaliser('modification', $verrouille,
                ['quantite_disponible' => (float) $intrant->quantite_disponible],
                ['quantite_disponible' => $quantiteReelle],
            );

            return $mouvement;
        });
    }

    /**
     * Applique un mouvement et met le solde a jour.
     *
     * @param  array<string, mixed>  $options  campagne_id, activite_id, cout_unitaire,
     *                                         date, date_peremption, motif
     *
     * @throws StockInsuffisant si la sortie rendrait le stock negatif
     */
    private function enregistrer(Intrant $intrant, string $type, float $quantite, array $options): MouvementStock
    {
        if ($quantite <= 0) {
            throw new \InvalidArgumentException('La quantite d\'un mouvement doit etre strictement positive.');
        }

        [$mouvement, $enAlerte, $restant] = DB::transaction(function () use ($intrant, $type, $quantite, $options) {
            // Le verrou est pose ici et tenu jusqu'au commit : c'est lui qui
            // serialise les mouvements concurrents sur le meme intrant.
            $verrouille = $this->verrouiller($intrant);

            $disponible = (float) $verrouille->quantite_disponible;
            $sortant = in_array($type, Intrant::MOUVEMENTS_SORTANTS, true);
            $apres = $sortant ? $disponible - $quantite : $disponible + $quantite;

            if ($apres < 0) {
                throw new StockInsuffisant($verrouille, $quantite, $disponible);
            }

            $mouvement = $this->ecrire($verrouille, $type, $quantite, $apres, $options);

            $verrouille->quantite_disponible = $apres;

            if (! $sortant && isset($options['cout_unitaire'])) {
                $verrouille->cout_unitaire_moyen = $this->coutMoyenPondere(
                    $disponible,
                    (float) $verrouille->cout_unitaire_moyen,
                    $quantite,
                    (float) $options['cout_unitaire'],
                );
            }

            $verrouille->save();

            return [$mouvement, $verrouille->estEnAlerte(), $apres];
        });

        // L'evenement part apres le commit : prevenir d'une rupture sur un
        // mouvement finalement annule serait une fausse alerte.
        if ($enAlerte) {
            StockCritique::dispatch($intrant->refresh(), $restant);
        }

        return $mouvement;
    }

    /**
     * Relit l'intrant avec un verrou d'ecriture.
     *
     * withoutGlobalScopes est volontaire : le service est appele depuis des
     * jobs ou aucun utilisateur n'est authentifie, et l'isolation a deja ete
     * verifiee par la policy au moment de la requete.
     */
    private function verrouiller(Intrant $intrant): Intrant
    {
        return Intrant::withoutGlobalScopes()
            ->whereKey($intrant->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function ecrire(
        Intrant $intrant,
        string $type,
        float $quantite,
        float $apres,
        array $options,
    ): MouvementStock {
        return MouvementStock::create([
            'exploitation_id' => $intrant->exploitation_id,
            'intrant_id' => $intrant->id,
            'campagne_id' => $options['campagne_id'] ?? null,
            'activite_id' => $options['activite_id'] ?? null,
            'user_id' => Auth::id(),
            'type' => $type,
            'quantite' => round($quantite, 2),
            'quantite_apres' => round($apres, 2),
            'cout_unitaire' => $options['cout_unitaire'] ?? null,
            'date' => $options['date'] ?? Carbon::now()->toDateString(),
            'date_peremption' => $options['date_peremption'] ?? null,
            'motif' => $options['motif'] ?? null,
        ]);
    }

    /**
     * Cout moyen pondere apres une entree. Un sac achete plus cher ne
     * remplace pas le prix des precedents : il le deplace a proportion.
     */
    private function coutMoyenPondere(
        float $stockAvant,
        float $coutAvant,
        float $quantiteEntree,
        float $coutEntree,
    ): float {
        $total = $stockAvant + $quantiteEntree;

        if ($total <= 0) {
            return round($coutEntree, 2);
        }

        return round((($stockAvant * $coutAvant) + ($quantiteEntree * $coutEntree)) / $total, 2);
    }
}
