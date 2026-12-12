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

/**
 * Ventes de l'exploitation, et bons de livraison de lait.
 *
 * Une recette nait brouillon : modifiable, sans valeur probante. L'emettre
 * la fige, lui donne un jeton QR et la signe avec la cle privee de
 * l'exploitation. A partir de la, trois choses sont vraies :
 *
 *  - la laiterie peut verifier seule, avec la cle publique, que le bon vient
 *    bien de cette exploitation ;
 *  - personne ne peut en changer le montant sans invalider la signature ;
 *  - l'exploitation ne peut pas nier l'avoir emis, puisqu'elle seule detient
 *    la cle privee.
 *
 * C'est la raison d'etre de RSA ici : AES protegerait le contenu, mais ne
 * dirait rien de son origine.
 */
class ServiceRecette
{
    public function __construct(
        private readonly Chiffrement $chiffrement,
        private readonly GestionCles $cles,
        private readonly ServiceAudit $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $donnees  type, date, quantite,
     *                                         prix_unitaire, montant,
     *                                         campagne_id, bovin_id
     */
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

    /**
     * Fige la recette, lui attribue un jeton QR et la signe.
     *
     * La signature est calculee apres l'attribution du QR, parce que le
     * jeton fait partie du document signe : sans cela, on pourrait recoller
     * une signature valide sur un QR different.
     */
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

    /**
     * Verifie un bon de livraison presente par son jeton QR.
     *
     * Deux controles independants, et c'est voulu :
     *  - la signature prouve l'origine et l'integrite du document ;
     *  - la chaine HMAC prouve qu'aucune ligne voisine n'a ete retiree.
     *
     * Une signature valide sur une chaine cassee signalerait une base
     * manipulee apres l'emission.
     *
     * @return array{recette: Recette|null, signature_valide: bool, chaine_valide: bool}
     */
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

    /**
     * Enregistre l'encaissement. La reference de paiement est chiffree par
     * le modele : c'est une donnee bancaire, elle n'a rien a faire en clair.
     */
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

    /**
     * Jeton public du QR code : 32 caracteres tires au hasard.
     *
     * Volontairement sans rapport avec l'identifiant de la recette. Un QR
     * numerote sequentiellement laisserait deviner les bons voisins et
     * revelerait le volume d'activite de l'exploitation.
     */
    private function jetonUnique(): string
    {
        do {
            $jeton = Str::lower(Str::random(32));
        } while (Recette::withoutGlobalScopes()->where('qr_code', $jeton)->exists());

        return $jeton;
    }

    /**
     * @param  array<string, mixed>  $donnees
     */
    private function montant(array $donnees): float
    {
        if (isset($donnees['montant'])) {
            return round((float) $donnees['montant'], 2);
        }

        return round((float) ($donnees['quantite'] ?? 0) * (float) ($donnees['prix_unitaire'] ?? 0), 2);
    }
}
