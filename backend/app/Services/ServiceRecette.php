<?php

namespace App\Services;

use App\Events\RecetteEmise;
use App\Models\Client;
use App\Models\Recette;
use App\Services\Crypto\Chiffrement;
use App\Services\Crypto\GestionCles;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ServiceRecette
{
    public function __construct(
        private readonly Chiffrement $chiffrement,
        private readonly GestionCles $cles,
        private readonly ServiceAudit $audit,
    ) {}

    public function creer(Client $client, array $donnees): Recette
    {
        return DB::transaction(function () use ($client, $donnees): Recette {
            $recette = Recette::create([
                'exploitation_id' => $client->exploitation_id,
                'campagne_id' => $donnees['campagne_id'] ?? null,
                'client_id' => $client->id,
                'bovin_id' => $donnees['bovin_id'] ?? null,
                'user_id' => Auth::id(),
                'type' => $donnees['type'],
                'date' => Carbon::parse($donnees['date'])->toDateString(),
                'quantite' => $donnees['quantite'] ?? null,
                'prix_unitaire' => $donnees['prix_unitaire'] ?? null,
                'montant' => $this->montant($donnees),
                'statut' => 'brouillon',
            ]);
            $this->audit->journaliser('creation', $recette, null, ['montant' => $recette->montant]);

            return $recette;
        });
    }

    public function emettre(Recette $recette): Recette
    {
        if ($recette->statut !== 'brouillon') {
            throw new RuntimeException('Seule une recette au brouillon peut etre emise.');
        }

        return DB::transaction(function () use ($recette): Recette {
            $recette->forceFill([
                'qr_code' => $this->jetonUnique(),
                'statut' => 'emise',
            ])->save();

            $recette->forceFill([
                'signature' => $this->chiffrement->signer(
                    $recette->documentASigner(),
                    $this->cles->clePriveeSignature($recette->exploitation_id),
                ),
            ])->save();
            $this->audit->journaliser('modification', $recette,
                ['statut' => 'brouillon'],
                ['statut' => 'emise', 'qr_code' => $recette->qr_code],
            );
            RecetteEmise::dispatch($recette);

            return $recette;
        });
    }

    public function verifierParJeton(string $jeton): array
    {
        $recette = Recette::withoutGlobalScopes()->where('qr_code', $jeton)->first();

        if ($recette === null || $recette->signature === null) {
            return ['recette' => null, 'signature_valide' => false, 'chaine_valide' => false];
        }

        return [
            'recette' => $recette,
            'signature_valide' => $this->chiffrement->verifier(
                $recette->documentASigner(),
                $recette->signature,
                $this->cles->clePubliqueSignature($recette->exploitation_id),
            ),
            'chaine_valide' => $recette->empreinteEstCoherente(),
        ];
    }

    public function encaisser(Recette $recette, string $mode, ?string $reference = null): Recette
    {
        return DB::transaction(function () use ($recette, $mode, $reference): Recette {
            $recette->forceFill([
                'statut' => 'payee',
                'mode_paiement' => $mode,
                'reference_paiement' => $reference,
            ])->save();
            $this->audit->journaliser('modification', $recette, ['statut' => 'emise'], ['statut' => 'payee']);

            return $recette;
        });
    }

    private function jetonUnique(): string
    {
        do {
            $jeton = Str::lower(Str::random(32));
        } while (Recette::withoutGlobalScopes()->where('qr_code', $jeton)->exists());

        return $jeton;
    }

    private function montant(array $donnees): float
    {
        if (isset($donnees['montant'])) {
            return round((float) $donnees['montant'], 2);
        }

        return round((float) ($donnees['quantite'] ?? 0) * (float) ($donnees['prix_unitaire'] ?? 0), 2);
    }
}
