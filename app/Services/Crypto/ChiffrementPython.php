<?php

namespace App\Services\Crypto;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SensitiveParameter;

/**
 * Implementation de reference : toutes les primitives sont calculees par le
 * microservice FastAPI ecrit en Python, avec la bibliotheque « cryptography ».
 *
 * Laravel ne fait ici que transporter des messages. Aucune cle en clair
 * n'est persistee cote PHP : la cle AES d'une exploitation ne circule que le
 * temps d'un appel, et la cle privee RSA reste chiffree partout ailleurs.
 *
 * Les signatures produites par ce pilote sont des RSA-PSS SHA-256, marquees
 * « rsa-pss-sha256: » pour que la verification sache quoi appliquer.
 */
class ChiffrementPython implements Chiffrement
{
    /**
     * Routes ou un 422 signifie « donnee alteree » et non « requete mal
     * formee » : ce sont les seules ou le service peut echouer a cause du
     * contenu plutot qu'a cause de l'appel.
     */
    private const ROUTES_DECHIFFREMENT = ['/dechiffrer', '/enveloppe/ouvrir'];

    public function __construct(
        private readonly string $url,
        private readonly int $timeout = 5,
        private readonly ?string $jeton = null,
        private readonly int $tailleRsa = 2048,
    ) {}

    public function genererCleAes(): string
    {
        return $this->appeler('/cle/aes')['cle'];
    }

    public function genererPaireRsa(): array
    {
        $reponse = $this->appeler('/cle/rsa', ['taille' => $this->tailleRsa]);

        return ['privee' => $reponse['privee'], 'publique' => $reponse['publique']];
    }

    public function chiffrer(string $clair, #[SensitiveParameter] string $cleAes): string
    {
        return $this->appeler('/chiffrer', ['clair' => $clair, 'cle' => $cleAes])['message'];
    }

    public function dechiffrer(string $chiffre, #[SensitiveParameter] string $cleAes): string
    {
        return $this->appeler('/dechiffrer', ['message' => $chiffre, 'cle' => $cleAes])['clair'];
    }

    public function enveloppeCle(#[SensitiveParameter] string $cleAes, string $pemPublique): string
    {
        return $this->appeler('/enveloppe', [
            'cle' => $cleAes,
            'pem_publique' => $pemPublique,
        ])['enveloppe'];
    }

    public function ouvreEnveloppe(string $enveloppe, #[SensitiveParameter] string $pemPrivee): string
    {
        return $this->appeler('/enveloppe/ouvrir', [
            'enveloppe' => $enveloppe,
            'pem_privee' => $pemPrivee,
        ])['cle'];
    }

    public function signer(string $message, #[SensitiveParameter] string $pemPrivee): string
    {
        return $this->appeler('/signer', [
            'message' => $message,
            'pem_privee' => $pemPrivee,
        ])['signature'];
    }

    public function verifier(string $message, string $signature, string $pemPublique): bool
    {
        return (bool) $this->appeler('/verifier', [
            'message' => $message,
            'signature' => $signature,
            'pem_publique' => $pemPublique,
        ])['valide'];
    }

    public function empreinte(string $message, #[SensitiveParameter] string $cle): string
    {
        return $this->appeler('/empreinte', ['message' => $message, 'cle' => $cle])['empreinte'];
    }

    public function racineMerkle(array $empreintes): string
    {
        return $this->appeler('/merkle', ['empreintes' => array_values($empreintes)])['racine'];
    }

    /**
     * @param  array<string, mixed>  $corps
     * @return array<string, mixed>
     */
    private function appeler(string $chemin, array $corps = []): array
    {
        try {
            $reponse = $this->requete()->post($this->url.$chemin, $corps);
        } catch (ConnectionException $e) {
            // On journalise sans le corps : il contient des cles.
            Log::error('Service de cryptographie injoignable', ['chemin' => $chemin]);

            throw ErreurCrypto::serviceIndisponible($e->getMessage());
        }

        if ($reponse->status() === 422 && in_array($chemin, self::ROUTES_DECHIFFREMENT, true)) {
            throw ErreurCrypto::dechiffrementImpossible();
        }

        if ($reponse->failed()) {
            Log::error('Service de cryptographie en erreur', [
                'chemin' => $chemin,
                'statut' => $reponse->status(),
            ]);

            throw ErreurCrypto::serviceIndisponible('statut HTTP '.$reponse->status());
        }

        /** @var array<string, mixed> $donnees */
        $donnees = $reponse->json();

        return $donnees;
    }

    private function requete(): PendingRequest
    {
        $requete = Http::timeout($this->timeout)
            ->connectTimeout(2)
            ->acceptJson()
            ->asJson();

        return $this->jeton === null ? $requete : $requete->withToken($this->jeton);
    }
}
