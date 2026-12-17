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

class ServiceTraitement
{
    public function __construct(
        private readonly ServiceStock $stock,
        private readonly ServiceAudit $audit,
    ) {}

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

    public function productionsARisque(Traitement $traitement): Collection
    {
        if ($traitement->fin_delai_attente === null) {
            return new Collection;
        }

        return Production::where('bovin_id', $traitement->bovin_id)
            ->collectable()
            ->whereDate('date', '>=', $traitement->date->toDateString())
            ->whereDate('date', '<=', $traitement->fin_delai_attente->toDateString())
            ->get();
    }

    private function delaiApplicable(array $donnees, ?Intrant $intrant): int
    {
        $parDefaut = $intrant?->delai_attente_lait_jours ?? 0;
        $saisi = isset($donnees['delai_attente_jours']) ? (int) $donnees['delai_attente_jours'] : null;

        return $saisi === null ? $parDefaut : max($saisi, $parDefaut);
    }
}
