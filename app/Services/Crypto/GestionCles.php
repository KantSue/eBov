<?php

namespace App\Services\Crypto;

use App\Models\CleExploitation;
use App\Models\Exploitation;
use Illuminate\Support\Facades\DB;

class GestionCles
{
    private array $cache = [];

    public function __construct(private readonly Chiffrement $chiffrement) {}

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

    public function clePriveeSignature(int $exploitationId): string
    {
        $trousseau = $this->trousseau($exploitationId);

        return $this->chiffrement->dechiffrer(
            $trousseau->cle_privee_signature_chiffree,
            $this->cleAes($exploitationId),
        );
    }

    public function clePubliqueSignature(int $exploitationId): string
    {
        return $this->trousseau($exploitationId)->cle_publique_signature;
    }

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

    public function cleSysteme(): string
    {
        return base64_encode(hash_hmac('sha256', 'journal-systeme', (string) config('app.key'), true));
    }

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
