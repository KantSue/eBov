<?php

namespace App\Services;

use App\Events\StockCritique;
use App\Exceptions\StockInsuffisant;
use App\Models\Intrant;
use App\Models\MouvementStock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ServiceStock
{
    public function __construct(private readonly ServiceAudit $audit) {}

    public function entrer(Intrant $intrant, float $quantite, array $options = []): MouvementStock
    {
        return $this->enregistrer($intrant, 'entree', $quantite, $options);
    }

    public function consommer(Intrant $intrant, float $quantite, array $options = []): MouvementStock
    {
        return $this->enregistrer($intrant, 'consommation', $quantite, $options);
    }

    public function sortir(Intrant $intrant, float $quantite, array $options = []): MouvementStock
    {
        return $this->enregistrer($intrant, 'sortie', $quantite, $options);
    }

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

    private function enregistrer(Intrant $intrant, string $type, float $quantite, array $options): MouvementStock
    {
        if ($quantite <= 0) {
            throw new \InvalidArgumentException('La quantite d\'un mouvement doit etre strictement positive.');
        }

        [$mouvement, $enAlerte, $restant] = DB::transaction(function () use ($intrant, $type, $quantite, $options) {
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
        if ($enAlerte) {
            StockCritique::dispatch($intrant->refresh(), $restant);
        }

        return $mouvement;
    }

    private function verrouiller(Intrant $intrant): Intrant
    {
        return Intrant::withoutGlobalScopes()
            ->whereKey($intrant->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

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
