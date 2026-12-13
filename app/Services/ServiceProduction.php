<?php

namespace App\Services;

use App\Events\ProductionEnregistree;
use App\Models\Bovin;
use App\Models\Campagne;
use App\Models\Production;
use App\Models\Traitement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Saisie des traites.
 *
 * Deux regles metier y sont appliquees avant toute ecriture :
 *
 *  - le lait d'un animal sous delai d'attente est automatiquement ecarte.
 *    Ce n'est pas au trayeur d'y penser a cinq heures du matin : le systeme
 *    connait les soins, il decide. Cocher soi-meme « lait bon » ne sert a
 *    rien, le service ecrase la valeur ;
 *
 *  - une traite est immuable. L'unicite (animal, date, moment) l'impose en
 *    base, et la chaine HMAC la scelle. Corriger une erreur de saisie passe
 *    par une annulation tracee, jamais par une reecriture silencieuse.
 */
class ServiceProduction
{
    public function __construct(private readonly ServiceAudit $audit) {}

    /**
     * @param  array<string, mixed>  $donnees  date, moment, litres,
     *                                         taux_matiere_grasse, taux_proteine
     */
    public function enregistrer(Campagne $campagne, Bovin $bovin, array $donnees): Production
    {
        $production = DB::transaction(function () use ($campagne, $bovin, $donnees): Production {
            $date = Carbon::parse($donnees['date']);
            $traitement = $this->traitementCouvrant($bovin, $date);

            return Production::create([
                'exploitation_id' => $campagne->exploitation_id,
                'campagne_id' => $campagne->id,
                'bovin_id' => $bovin->id,
                'user_id' => Auth::id(),
                'date' => $date->toDateString(),
                'moment' => $donnees['moment'],
                'litres' => $donnees['litres'],
                'lait_ecarte' => $traitement !== null,
                'motif_ecart' => $traitement === null
                    ? null
                    : sprintf(
                        'Delai d\'attente jusqu\'au %s (traitement du %s)',
                        $traitement->fin_delai_attente->format('d/m/Y'),
                        $traitement->date->format('d/m/Y'),
                    ),
                'taux_matiere_grasse' => $donnees['taux_matiere_grasse'] ?? null,
                'taux_proteine' => $donnees['taux_proteine'] ?? null,
            ]);
        });

        ProductionEnregistree::dispatch($production);

        return $production;
    }

    /**
     * Volume collectable d'une journee : le lait ecarte en est exclu, c'est
     * ce chiffre que l'eleveur peut reellement livrer.
     */
    public function volumeCollectable(int $exploitationId, string $date): float
    {
        return (float) Production::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->whereDate('date', $date)
            ->collectable()
            ->sum('litres');
    }

    /**
     * Annule une traite erronee sans la reecrire : la ligne fautive reste,
     * la chaine reste intacte, et une ligne d'audit explique pourquoi elle
     * ne compte plus. C'est la contrepartie de l'immuabilite.
     */
    public function annuler(Production $production, string $motif): Production
    {
        DB::transaction(function () use ($production, $motif): void {
            $ancien = ['annulee_le' => null, 'motif_ecart' => $production->motif_ecart];

            // Seules les colonnes hors empreinte sont touchees : la chaine
            // porte les litres, la date et lait_ecarte, pas l'annulation.
            // C'est ce qui permet de corriger une erreur sans detruire la
            // preuve de ce qui avait ete saisi.
            $production->forceFill([
                'motif_ecart' => 'Annulee : '.$motif,
                'annulee_le' => now(),
                'annulee_par' => Auth::id(),
            ])->save();

            $this->audit->journaliser('modification', $production, $ancien, [
                'motif_ecart' => $production->motif_ecart,
                'annulee_le' => $production->annulee_le?->toIso8601String(),
            ]);
        });

        return $production;
    }

    /**
     * Traitement dont le delai d'attente couvre cette date, s'il existe.
     */
    private function traitementCouvrant(Bovin $bovin, Carbon $date): ?Traitement
    {
        return Traitement::where('bovin_id', $bovin->id)
            ->whereNotNull('fin_delai_attente')
            ->whereDate('date', '<=', $date->toDateString())
            ->whereDate('fin_delai_attente', '>=', $date->toDateString())
            ->orderByDesc('fin_delai_attente')
            ->first();
    }
}
