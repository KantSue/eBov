<?php

namespace App\Http\Resources;

use App\Models\Recette;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Recette
 */
class RecetteResource extends JsonResource
{
    /**
     * La signature et le document signe sont exposes : ce ne sont pas des
     * secrets. C'est meme l'inverse, la laiterie doit pouvoir les recuperer
     * pour verifier le bon avec la cle publique de l'exploitation.
     *
     * La reference de paiement, elle, reste chiffree en base et n'est
     * renvoyee qu'a la demande explicite.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'date' => $this->date?->toDateString(),
            'quantite' => $this->quantite === null ? null : (float) $this->quantite,
            'prix_unitaire' => $this->prix_unitaire === null ? null : (float) $this->prix_unitaire,
            'montant' => (float) $this->montant,
            'statut' => $this->statut,
            'mode_paiement' => $this->mode_paiement,
            'reference_paiement' => $this->when(
                $request->boolean('avec_reference'),
                fn () => $this->reference_paiement,
            ),
            'client_id' => $this->client_id,
            'client' => new ClientResource($this->whenLoaded('client')),
            'campagne_id' => $this->campagne_id,
            'bovin_id' => $this->bovin_id,
            'qr_code' => $this->qr_code,
            'signature' => $this->signature,
            'document_signe' => $this->when(
                $this->signature !== null,
                fn (): string => $this->documentASigner(),
            ),
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}
