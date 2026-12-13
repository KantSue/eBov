<?php

namespace App\Http\Resources;

use App\Models\Depense;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Depense
 */
class DepenseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'categorie' => $this->categorie,
            'date' => $this->date?->toDateString(),
            'montant' => (float) $this->montant,
            'description' => $this->description,
            'campagne_id' => $this->campagne_id,
            'activite_id' => $this->activite_id,
            'traitement_id' => $this->traitement_id,
            // Une depense issue d'une operation technique n'est pas
            // modifiable : l'indiquer evite a l'interface de proposer un
            // bouton que le serveur refusera.
            'generee_automatiquement' => $this->activite_id !== null || $this->traitement_id !== null,
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}
