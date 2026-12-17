<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\Bovin;
use App\Models\Campagne;
use App\Models\Depense;
use App\Models\Intrant;
use App\Models\PartAlimentation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceActivite
{
    private const CHAMPS_A_EFFET = ['type', 'campagne_id', 'bovin_id', 'intrant_id', 'quantite', 'cout', 'date'];

    public function __construct(private readonly ServiceStock $stock) {}

    public function enregistrer(array $donnees): Activite
    {
        $donnees = $this->sansCoutVide($donnees);

        return DB::transaction(function () use ($donnees): Activite {
            $activite = Activite::create($donnees + ['user_id' => Auth::id()]);
            if ($activite->estAlimentation()) {
                $this->appliquer($activite);
            }

            return $activite;
        });
    }

    public function modifier(Activite $activite, array $donnees): Activite
    {
        $donnees = $this->sansCoutVide($donnees);

        return DB::transaction(function () use ($activite, $donnees): Activite {
            $activite->fill($donnees);

            if (! $activite->estAlimentation()) {
                $activite->intrant_id = null;
                $activite->quantite = null;
            }

            if (! $activite->isDirty(self::CHAMPS_A_EFFET)) {
                $activite->save();

                return $activite;
            }
            $this->annulerEffets($activite);
            $activite->save();

            if ($activite->estAlimentation()) {
                $this->appliquer($activite);
            }

            return $activite;
        });
    }

    public function supprimer(Activite $activite): void
    {
        DB::transaction(function () use ($activite): void {
            $this->annulerEffets($activite);
            $activite->delete();
        });
    }

    private function appliquer(Activite $activite): void
    {
        $bovins = $this->animauxNourris($activite);
        $quantite = $activite->quantite === null ? null : (float) $activite->quantite;
        $intrant = $activite->intrant_id === null ? null : Intrant::findOrFail($activite->intrant_id);

        if ($intrant !== null && $quantite !== null) {
            $this->stock->consommer($intrant, $quantite, [
                'campagne_id' => $activite->campagne_id,
                'activite_id' => $activite->id,
                'date' => $activite->date->toDateString(),
                'motif' => 'Distribution d\'aliment',
            ]);

            $activite->cout = round($quantite * (float) $intrant->refresh()->cout_unitaire_moyen, 2);
            $activite->saveQuietly();
        }

        $cout = (float) $activite->cout;
        if ($cout > 0) {
            Depense::create([
                'exploitation_id' => $activite->exploitation_id,
                'campagne_id' => $activite->campagne_id,
                'activite_id' => $activite->id,
                'user_id' => Auth::id(),
                'categorie' => 'alimentation',
                'date' => $activite->date->toDateString(),
                'montant' => $cout,
                'description' => $intrant !== null
                    ? sprintf('Alimentation : %s %s %s', $intrant->nom, $this->nombre($quantite), $intrant->unite)
                    : 'Alimentation : '.($activite->description ?: 'distribution'),
            ]);
        }

        if ($cout <= 0 && $quantite === null) {
            return;
        }
        $parts = $bovins->count();
        $couts = $this->repartir($cout, $parts);
        $quantites = $quantite === null ? array_fill(0, $parts, null) : $this->repartir($quantite, $parts);

        foreach ($bovins->values() as $rang => $bovin) {
            PartAlimentation::create([
                'exploitation_id' => $activite->exploitation_id,
                'activite_id' => $activite->id,
                'bovin_id' => $bovin->id,
                'campagne_id' => $activite->campagne_id,
                'intrant_id' => $intrant?->id,
                'date' => $activite->date->toDateString(),
                'quantite' => $quantites[$rang],
                'cout' => $couts[$rang],
            ]);
        }
    }

    private function annulerEffets(Activite $activite): void
    {
        if ($activite->getOriginal('type') !== 'alimentation') {
            return;
        }

        $intrantId = $activite->getOriginal('intrant_id');
        $quantite = $activite->getOriginal('quantite');

        if ($intrantId !== null && $quantite !== null) {
            $intrant = Intrant::find($intrantId);

            if ($intrant !== null) {
                $this->stock->entrer($intrant, (float) $quantite, [
                    'campagne_id' => $activite->getOriginal('campagne_id'),
                    'activite_id' => $activite->id,
                    'date' => Carbon::today()->toDateString(),
                    'motif' => 'Retour en stock : distribution corrigee ou supprimee',
                ]);
            }
        }

        Depense::where('activite_id', $activite->id)->delete();
        PartAlimentation::where('activite_id', $activite->id)->delete();
    }

    private function animauxNourris(Activite $activite): Collection
    {
        if ($activite->bovin_id !== null) {
            return collect([Bovin::findOrFail($activite->bovin_id)]);
        }

        $campagne = Campagne::findOrFail($activite->campagne_id);

        $bovins = Bovin::withoutGlobalScopes()
            ->where('exploitation_id', $activite->exploitation_id)
            ->where('unite_production_id', $campagne->unite_production_id)
            ->presents()
            ->whereDate('date_naissance', '<=', $activite->date->toDateString())
            ->orderBy('id')
            ->get();

        if ($bovins->isEmpty()) {
            throw ValidationException::withMessages([
                'bovin_id' => 'Aucun animal present dans l\'unite de cette campagne : indiquez l\'animal nourri.',
            ]);
        }

        return $bovins;
    }

    private function repartir(float $total, int $parts): array
    {
        $centimes = (int) round($total * 100);
        $base = intdiv($centimes, $parts);
        $reste = $centimes - $base * $parts;
        $resultat = [];
        for ($i = 0; $i < $parts; $i++) {
            $resultat[] = ($base + ($i < $reste ? 1 : 0)) / 100;
        }

        return $resultat;
    }

    private function sansCoutVide(array $donnees): array
    {
        if (array_key_exists('cout', $donnees) && $donnees['cout'] === null) {
            unset($donnees['cout']);
        }

        return $donnees;
    }

    private function nombre(?float $valeur): string
    {
        return rtrim(rtrim(number_format((float) $valeur, 2, ',', ' '), '0'), ',');
    }
}
