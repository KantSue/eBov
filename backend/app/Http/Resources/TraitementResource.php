<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

class TraitementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date?->toDateString(),
            'motif' => $this->motif,
            'dose' => $this->dose,
            'delai_attente_jours' => $this->delai_attente_jours,
            'fin_delai_attente' => $this->fin_delai_attente?->toDateString(),
            'lait_ecarte_actuellement' => $this->fin_delai_attente !== null
                && $this->fin_delai_attente->isFuture(),
            'diagnostic' => $this->when(
                Gate::allows('voirDiagnostic', $this->resource),
                fn () => $this->diagnostic,
            ),
            'cout' => (float) $this->cout,
            'bovin_id' => $this->bovin_id,
            'bovin' => new BovinResource($this->whenLoaded('bovin')),
            'intrant_id' => $this->intrant_id,
            'intrant' => new IntrantResource($this->whenLoaded('intrant')),
            'auteur' => new UserResource($this->whenLoaded('auteur')),
            'integrite' => $this->when(
                $request->boolean('avec_integrite'),
                fn (): array => [
                    'hash' => $this->hash,
                    'previous_hash' => $this->previous_hash,
                    'coherente' => $this->empreinteEstCoherente(),
                ],
            ),
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}
