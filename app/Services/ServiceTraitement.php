<?php

namespace App\Services;

use App\Events\TraitementEnregistre;
use App\Models\Bovin;
use App\Models\Depense;
use App\Models\Intrant;
use App\Models\Production;
use App\Models\Traitement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Module specialise du projet : le suivi sanitaire.
 *
 * Enregistrer un soin n'est pas une simple insertion. Dans une seule
 * transaction, le service :
 *   1. ecrit le traitement, chaine et diagnostic chiffre ;
 *   2. calcule la fin du delai d'attente du lait ;
 *   3. sort du stock la dose de medicament reellement administree ;
 *   4. enregistre la depense veterinaire correspondante.
 *
 * Si le stock de medicament est insuffisant, rien n'est ecrit : on ne veut
 * pas d'un traitement consigne sans produit, ni d'un produit decompte sans
 * traitement.
 */
class ServiceTraitement
{
    public function __construct(
        private readonly ServiceStock $stock,
        private readonly ServiceAudit $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $donnees  date, motif, diagnostic, dose,
     *                                         cout, intrant_id, campagne_id,
     *                                         quantite_utilisee, delai_attente_jours
     */
    public function enregistrer(Bovin $bovin, array $donnees): Traitement
    {
        $traitement = DB::transaction(function () use ($bovin, $donnees): Traitement {
            $intrant = isset($donnees['intrant_id'])
                ? Intrant::findOrFail($donnees['intrant_id'])
                : null;

            $date = Carbon::parse($donnees['date']);
            $delai = $this->delaiApplicable($donnees, $intrant);

            $traitement = Traitement::create([
                'exploitation_id' => $bovin->exploitation_id,
                'bovin_id' => $bovin->id,
                'campagne_id' => $donnees['campagne_id'] ?? null,
                'intrant_id' => $intrant?->id,
                'user_id' => Auth::id(),
                'date' => $date->toDateString(),
                'motif' => $donnees['motif'],
                'diagnostic' => $donnees['diagnostic'] ?? null,
                'dose' => $donnees['dose'] ?? null,
                'cout' => $donnees['cout'] ?? 0,
                'delai_attente_jours' => $delai,
                // Le lait redevient collectable le lendemain du dernier jour
                // d'attente ; on stocke donc le dernier jour ecarte.
                'fin_delai_attente' => $delai > 0 ? $date->copy()->addDays($delai)->toDateString() : null,
            ]);

            if ($intrant !== null && ! empty($donnees['quantite_utilisee'])) {
                $this->stock->consommer($intrant, (float) $donnees['quantite_utilisee'], [
                    'campagne_id' => $donnees['campagne_id'] ?? null,
                    'date' => $date->toDateString(),
                    'motif' => 'Traitement du bovin '.$bovin->numero_boucle,
                ]);
            }

            if ((float) ($donnees['cout'] ?? 0) > 0) {
                Depense::create([
                    'exploitation_id' => $bovin->exploitation_id,
                    'campagne_id' => $donnees['campagne_id'] ?? null,
                    'traitement_id' => $traitement->id,
                    'user_id' => Auth::id(),
                    'categorie' => 'veterinaire',
                    'date' => $date->toDateString(),
                    'montant' => $donnees['cout'],
                    'description' => 'Traitement : '.$donnees['motif'],
                ]);
            }

            $this->audit->journaliser('creation', $traitement, null, [
                'bovin_id' => $bovin->id,
                'motif' => $donnees['motif'],
                'delai_attente_jours' => $delai,
            ]);

            return $traitement;
        });

        TraitementEnregistre::dispatch($traitement);

        return $traitement;
    }

    /**
     * Traites deja enregistrees qui tombent dans le delai d'attente.
     *
     * Elles ne sont pas corrigees : une production est scellee par sa
     * chaine HMAC, la reecrire reviendrait a casser la preuve que l'on
     * cherche justement a produire. On les signale, et c'est a l'eleveur de
     * retirer ce lait de la collecte s'il en est encore temps.
     *
     * @return Collection<int, Production>
     */
    public function productionsARisque(Traitement $traitement): Collection
    {
        if ($traitement->fin_delai_attente === null) {
            return new Collection;
        }

        return Production::where('bovin_id', $traitement->bovin_id)
            ->where('lait_ecarte', false)
            ->whereDate('date', '>=', $traitement->date->toDateString())
            ->whereDate('date', '<=', $traitement->fin_delai_attente->toDateString())
            ->get();
    }

    /**
     * Le delai saisi par le veterinaire l'emporte sur celui du produit :
     * il peut l'allonger selon l'etat de l'animal, jamais le raccourcir
     * en dessous de ce que la notice impose.
     *
     * @param  array<string, mixed>  $donnees
     */
    private function delaiApplicable(array $donnees, ?Intrant $intrant): int
    {
        $parDefaut = $intrant?->delai_attente_lait_jours ?? 0;
        $saisi = isset($donnees['delai_attente_jours']) ? (int) $donnees['delai_attente_jours'] : null;

        return $saisi === null ? $parDefaut : max($saisi, $parDefaut);
    }
}
