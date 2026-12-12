<?php

namespace App\Services\Crypto;

use App\Models\CleExploitation;
use App\Models\Exploitation;
use Illuminate\Support\Facades\DB;

/**
 * Trousseau de chaque exploitation : creation, ouverture et rotation.
 *
 * Le schema est celui du chiffrement enveloppe :
 *
 *   cle AES de l'exploitation  ->  enfermee par la cle publique RSA maitre
 *   cle privee RSA de signature ->  chiffree par la cle AES de l'exploitation
 *
 * Consequence pratique : voler la base ne suffit pas. Sans le fichier de la
 * cle privee maitre, qui n'est pas en base et pas versionne, aucune cle AES
 * ne s'ouvre, donc aucune colonne sensible ne se lit.
 *
 * Les cles ouvertes sont gardees en memoire le temps de la requete
 * seulement : jamais dans le cache applicatif, jamais en session.
 */
class GestionCles
{
    /** @var array<int, string> cles AES ouvertes, par exploitation */
    private array $cache = [];

    public function __construct(private readonly Chiffrement $chiffrement) {}

    /**
     * Cree le trousseau d'une exploitation qui vient de s'inscrire.
     * Appele dans la transaction d'inscription : sans trousseau, aucune
     * donnee sensible ne pourrait etre enregistree.
     */
    public function creerTrousseau(Exploitation $exploitation): CleExploitation
    {
        $cleAes = $this->chiffrement->genererCleAes();
        $paire = $this->chiffrement->genererPaireRsa();

        $trousseau = CleExploitation::withoutGlobalScopes()->create([
            'exploitation_id' => $exploitation->id,
            'cle_aes_chiffree' => $this->chiffrement->enveloppeCle($cleAes, $this->pemMaitrePublique()),
            'cle_publique_signature' => $paire['publique'],
            'cle_privee_signature_chiffree' => $this->chiffrement->chiffrer($paire['privee'], $cleAes),
            'version' => 1,
            'active' => true,
        ]);

        $this->cache[$exploitation->id] = $cleAes;

        return $trousseau;
    }

    /**
     * Ouvre la cle AES d'une exploitation, en base64.
     */
    public function cleAes(int $exploitationId): string
    {
        if (isset($this->cache[$exploitationId])) {
            return $this->cache[$exploitationId];
        }

        $trousseau = $this->trousseau($exploitationId);

        return $this->cache[$exploitationId] = $this->chiffrement->ouvreEnveloppe(
            $trousseau->cle_aes_chiffree,
            $this->pemMaitrePrivee(),
        );
    }

    /**
     * Cle privee RSA de signature, en clair, au format PEM.
     * A n'utiliser que pour signer, jamais pour exposer.
     */
    public function clePriveeSignature(int $exploitationId): string
    {
        $trousseau = $this->trousseau($exploitationId);

        return $this->chiffrement->dechiffrer(
            $trousseau->cle_privee_signature_chiffree,
            $this->cleAes($exploitationId),
        );
    }

    /**
     * Cle publique RSA, au format PEM. Librement communicable : c'est elle
     * que la laiterie utilise pour verifier un bon de livraison.
     */
    public function clePubliqueSignature(int $exploitationId): string
    {
        return $this->trousseau($exploitationId)->cle_publique_signature;
    }

    /**
     * Remplace la paire de signature par une neuve, sans toucher a la cle
     * AES : les donnees chiffrees restent lisibles, mais les documents
     * signes a l'avenir le seront avec la nouvelle cle.
     */
    public function renouvelerSignature(int $exploitationId): CleExploitation
    {
        $trousseau = $this->trousseau($exploitationId);
        $paire = $this->chiffrement->genererPaireRsa();

        DB::transaction(function () use ($trousseau, $paire, $exploitationId): void {
            $trousseau->update([
                'cle_publique_signature' => $paire['publique'],
                'cle_privee_signature_chiffree' => $this->chiffrement->chiffrer(
                    $paire['privee'],
                    $this->cleAes($exploitationId),
                ),
                'version' => $trousseau->version + 1,
            ]);
        });

        return $trousseau->refresh();
    }

    /**
     * Cle de la plateforme elle-meme, derivee de APP_KEY.
     *
     * Elle ne sert qu'a chainer les lignes de journal qui n'appartiennent a
     * aucune exploitation : connexion d'un super-admin, action sur la
     * plateforme. Sans elle, ces lignes seraient les seules a echapper au
     * chainage, et donc les seules effacables sans laisser de trace.
     */
    public function cleSysteme(): string
    {
        return base64_encode(hash_hmac('sha256', 'journal-systeme', (string) config('app.key'), true));
    }

    /**
     * Oublie les cles gardees en memoire. Appele entre deux tests et a la
     * fin d'un job de file d'attente, ou le processus survit a la tache.
     */
    public function oublier(): void
    {
        $this->cache = [];
    }

    private function trousseau(int $exploitationId): CleExploitation
    {
        return CleExploitation::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->where('active', true)
            ->firstOrFail();
    }

    private function pemMaitrePublique(): string
    {
        return $this->lireFichier((string) config('ebov.crypto.cle_maitre_publique'));
    }

    private function pemMaitrePrivee(): string
    {
        return $this->lireFichier((string) config('ebov.crypto.cle_maitre_privee'));
    }

    private function lireFichier(string $chemin): string
    {
        if (! is_file($chemin)) {
            throw ErreurCrypto::cleIntrouvable($chemin);
        }

        $contenu = file_get_contents($chemin);

        if ($contenu === false) {
            throw ErreurCrypto::cleIntrouvable($chemin);
        }

        return $contenu;
    }
}
