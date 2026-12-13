<?php

namespace App\Http\Resources;

use App\Models\Bovin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Bovin
 */
class BovinResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_boucle' => $this->numero_boucle,
            'nom' => $this->nom,
            'race' => $this->race,
            'sexe' => $this->sexe,
            'statut' => $this->statut,
            'date_naissance' => $this->date_naissance?->toDateString(),
            'age_mois' => $this->ageEnMois(),
            'rang_lactation' => $this->rang_lactation,
            'date_dernier_velage' => $this->date_dernier_velage?->toDateString(),
            'jours_lactation' => $this->joursDeLactation(),
            'unite_production_id' => $this->unite_production_id,
            'unite_production' => new UniteProductionResource($this->whenLoaded('uniteProduction')),
            'mere_id' => $this->mere_id,
            // Calcule a la demande : la requete coute une sous-requete par
            // animal, inutile dans une liste de deux cents betes.
            'sous_delai_attente' => $this->when(
                $request->boolean('avec_delai_attente'),
                fn (): bool => $this->estSousDelaiAttente(),
            ),
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}
