<?php

namespace App\Services\Crypto;

use SensitiveParameter;

/**
 * Implementation PHP des primitives, fondee sur l'extension openssl.
 *
 * Elle sert aux tests automatises et de repli lorsque le microservice
 * Python n'est pas lance. Elle produit exactement le meme format de
 * message chiffre que lui ; seule la signature differe, car openssl en PHP
 * n'expose pas le remplissage PSS : ce pilote signe en PKCS#1 v1.5 et
 * marque ses signatures en consequence.
 */
class ChiffrementLocal implements Chiffrement
{
    private const ALGO_AES = 'aes-256-gcm';

    private const TAILLE_NONCE = 12;

    private const TAILLE_TAG = 16;

    private const PREFIXE_VERSION = 'v1';

    public const ALGO_SIGNATURE = 'rsa-pkcs1-sha256';

    public function __construct(
        private readonly int $tailleRsa = 2048,
        private readonly ?string $cheminOpensslConf = null,
    ) {}

    public function genererCleAes(): string
    {
        return base64_encode(random_bytes(32));
    }

    public function genererPaireRsa(): array
    {
        $options = [
            'private_key_bits' => $this->tailleRsa,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        if ($this->cheminOpensslConf !== null && is_file($this->cheminOpensslConf)) {
            $options['config'] = $this->cheminOpensslConf;
        }

        $ressource = openssl_pkey_new($options);

        if ($ressource === false) {
            throw ErreurCrypto::serviceIndisponible('generation RSA impossible');
        }

        openssl_pkey_export($ressource, $privee, null, $options);
        $details = openssl_pkey_get_details($ressource);

        if ($details === false) {
            throw ErreurCrypto::serviceIndisponible('cle RSA illisible');
        }

        return ['privee' => $privee, 'publique' => $details['key']];
    }

    public function chiffrer(string $clair, #[SensitiveParameter] string $cleAes): string
    {
        $nonce = random_bytes(self::TAILLE_NONCE);
        $tag = '';

        $chiffre = openssl_encrypt(
            $clair,
            self::ALGO_AES,
            $this->cleBinaire($cleAes),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            self::TAILLE_TAG,
        );

        if ($chiffre === false) {
            throw ErreurCrypto::serviceIndisponible('chiffrement AES impossible');
        }

        return implode('.', [
            self::PREFIXE_VERSION,
            $this->encoder($nonce),
            $this->encoder($chiffre),
            $this->encoder($tag),
        ]);
    }

    public function dechiffrer(string $chiffre, #[SensitiveParameter] string $cleAes): string
    {
        $parties = explode('.', $chiffre);

        if (count($parties) !== 4 || $parties[0] !== self::PREFIXE_VERSION) {
            throw ErreurCrypto::formatInvalide();
        }

        $clair = openssl_decrypt(
            $this->decoder($parties[2]),
            self::ALGO_AES,
            $this->cleBinaire($cleAes),
            OPENSSL_RAW_DATA,
            $this->decoder($parties[1]),
            $this->decoder($parties[3]),
        );

        // GCM verifie le tag : un octet modifie dans la base rend le
        // dechiffrement impossible, la fraude est donc detectee ici.
        if ($clair === false) {
            throw ErreurCrypto::dechiffrementImpossible();
        }

        return $clair;
    }

    public function enveloppeCle(#[SensitiveParameter] string $cleAes, string $pemPublique): string
    {
        $cle = openssl_pkey_get_public($pemPublique);

        if ($cle === false) {
            throw ErreurCrypto::serviceIndisponible('cle publique maitre illisible');
        }

        $enveloppe = '';

        if (! openssl_public_encrypt(base64_decode($cleAes), $enveloppe, $cle, OPENSSL_PKCS1_OAEP_PADDING)) {
            throw ErreurCrypto::serviceIndisponible('enveloppe RSA-OAEP impossible');
        }

        return base64_encode($enveloppe);
    }

    public function ouvreEnveloppe(string $enveloppe, #[SensitiveParameter] string $pemPrivee): string
    {
        $cle = openssl_pkey_get_private($pemPrivee);

        if ($cle === false) {
            throw ErreurCrypto::serviceIndisponible('cle privee maitre illisible');
        }

        $brute = '';

        if (! openssl_private_decrypt(base64_decode($enveloppe), $brute, $cle, OPENSSL_PKCS1_OAEP_PADDING)) {
            throw ErreurCrypto::dechiffrementImpossible();
        }

        return base64_encode($brute);
    }

    public function signer(string $message, #[SensitiveParameter] string $pemPrivee): string
    {
        $cle = openssl_pkey_get_private($pemPrivee);

        if ($cle === false) {
            throw ErreurCrypto::serviceIndisponible('cle privee de signature illisible');
        }

        $signature = '';

        if (! openssl_sign($message, $signature, $cle, OPENSSL_ALGO_SHA256)) {
            throw ErreurCrypto::serviceIndisponible('signature impossible');
        }

        return self::ALGO_SIGNATURE.':'.base64_encode($signature);
    }

    public function verifier(string $message, string $signature, string $pemPublique): bool
    {
        [$algorithme, $valeur] = $this->decouperSignature($signature);

        // Le remplissage PSS n'est pas accessible depuis openssl en PHP :
        // seul le microservice Python sait verifier ces signatures.
        if ($algorithme !== self::ALGO_SIGNATURE) {
            throw ErreurCrypto::algorithmeInconnu($algorithme);
        }

        $cle = openssl_pkey_get_public($pemPublique);

        if ($cle === false) {
            return false;
        }

        return openssl_verify($message, base64_decode($valeur), $cle, OPENSSL_ALGO_SHA256) === 1;
    }

    public function empreinte(string $message, #[SensitiveParameter] string $cle): string
    {
        return hash_hmac('sha256', $message, $this->cleBinaire($cle));
    }

    public function racineMerkle(array $empreintes): string
    {
        if ($empreintes === []) {
            return hash('sha256', '');
        }

        $niveau = array_values($empreintes);

        while (count($niveau) > 1) {
            $suivant = [];

            // Nombre impair de feuilles : la derniere est doublee pour
            // completer la paire, convention habituelle des arbres de Merkle.
            for ($i = 0; $i < count($niveau); $i += 2) {
                $gauche = $niveau[$i];
                $droite = $niveau[$i + 1] ?? $gauche;

                $suivant[] = hash('sha256', hex2bin($gauche).hex2bin($droite));
            }

            $niveau = $suivant;
        }

        return $niveau[0];
    }

    /**
     * @return array{0: string, 1: string} algorithme et valeur base64
     */
    private function decouperSignature(string $signature): array
    {
        $position = strpos($signature, ':');

        if ($position === false) {
            throw ErreurCrypto::formatInvalide();
        }

        return [substr($signature, 0, $position), substr($signature, $position + 1)];
    }

    private function cleBinaire(#[SensitiveParameter] string $cle): string
    {
        $brute = base64_decode($cle, true);

        if ($brute === false || strlen($brute) !== 32) {
            throw ErreurCrypto::formatInvalide();
        }

        return $brute;
    }

    private function encoder(string $brut): string
    {
        return rtrim(strtr(base64_encode($brut), '+/', '-_'), '=');
    }

    private function decoder(string $encode): string
    {
        $brut = base64_decode(strtr($encode, '-_', '+/'), true);

        if ($brut === false) {
            throw ErreurCrypto::formatInvalide();
        }

        return $brut;
    }
}
