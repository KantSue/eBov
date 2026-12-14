<?php

namespace App\Http\Resources;

use App\Models\Prediction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Prediction
 */
class PredictionResource extends JsonResource
{
    /**
     * La version du modele est renvoyee avec chaque prevision, et ce n'est
     * pas un detail : une prevision n'est interpretable qu'en sachant quel
     * modele l'a produite, surtout quand on en compare deux.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'date_prevue' => $this->date_prevue?->toDateString(),
            'valeur_predite' => $this->valeur_predite === null ? null : (float) $this->valeur_predite,
            'valeur_observee' => $this->valeur_observee === null ? null : (float) $this->valeur_observee,
            'ecart_relatif' => $this->ecartRelatif(),
            'anomalie' => $this->anomalie,
            'score' => $this->score === null ? null : (float) $this->score,
            'version_modele' => $this->version_modele,
            // Porte ce qu'un nombre ne dit pas : pour la rentabilite, la
            // marge detaillee, le segment du troupeau et le motif.
            'detail' => $this->detail,
            'traitee' => $this->traitee,
            'bovin_id' => $this->bovin_id,
            'bovin' => new BovinResource($this->whenLoaded('bovin')),
            'intrant_id' => $this->intrant_id,
            'intrant' => new IntrantResource($this->whenLoaded('intrant')),
        ];
    }
}
