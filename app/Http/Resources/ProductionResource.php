<?php

namespace App\Http\Resources;

use App\Models\Production;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Production
 */
class ProductionResource extends JsonResource
{
    /**
     * L'empreinte et son maillon precedent sont exposes a la demande : ils
     * ne servent a rien dans l'interface courante, mais permettent a un
     * verificateur externe de refaire le calcul sans acces a la base.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date?->toDateString(),
            'moment' => $this->moment,
            'litres' => (float) $this->litres,
            'lait_ecarte' => $this->lait_ecarte,
            'motif_ecart' => $this->motif_ecart,
            'annulee' => $this->annulee_le !== null,
            'annulee_le' => $this->annulee_le?->toIso8601String(),
            'taux_matiere_grasse' => $this->taux_matiere_grasse === null ? null : (float) $this->taux_matiere_grasse,
            'taux_proteine' => $this->taux_proteine === null ? null : (float) $this->taux_proteine,
            'bovin_id' => $this->bovin_id,
            'bovin' => new BovinResource($this->whenLoaded('bovin')),
            'campagne_id' => $this->campagne_id,
            'trayeur' => new UserResource($this->whenLoaded('trayeur')),
            'scellee' => $this->racine_merkle_id !== null,
            'integrite' => $this->when(
                $request->boolean('avec_integrite'),
                fn (): array => [
                    'hash' => $this->hash,
                    'previous_hash' => $this->previous_hash,
                    'coherente' => $this->empreinteEstCoherente(),
                    'donnees_scellees' => $this->donneesAChainer(),
                ],
            ),
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}
