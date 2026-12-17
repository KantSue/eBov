<?php

namespace App\Services;

use App\Models\JournalAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

class ServiceAudit
{
    public function journaliser(
        string $action,
        ?Model $entite = null,
        ?array $anciennes = null,
        ?array $nouvelles = null,
        ?User $utilisateur = null,
    ): JournalAudit {
        $utilisateur = $utilisateur ?? Auth::user();

        return JournalAudit::create([
            'exploitation_id' => $this->exploitationDe($entite, $utilisateur),
            'user_id' => $utilisateur?->id,
            'action' => $action,
            'entite_type' => $entite === null ? null : $entite::class,
            'entite_id' => $entite?->getKey(),
            'anciennes_valeurs' => $this->expurger($anciennes),
            'nouvelles_valeurs' => $this->expurger($nouvelles),
            'adresse_ip' => Request::ip(),
        ]);
    }

    public function connexion(User $utilisateur): JournalAudit
    {
        return $this->journaliser('connexion', null, null, null, $utilisateur);
    }

    public function deconnexion(User $utilisateur): JournalAudit
    {
        return $this->journaliser('deconnexion', null, null, null, $utilisateur);
    }

    public function accesRefuse(string $raison, ?Model $entite = null): JournalAudit
    {
        Log::warning('Acces refuse', [
            'raison' => $raison,
            'utilisateur' => Auth::id(),
            'entite' => $entite === null ? null : $entite::class.'#'.$entite->getKey(),
            'ip' => Request::ip(),
        ]);

        return $this->journaliser('acces_refuse', $entite, null, ['raison' => $raison]);
    }

    private function expurger(?array $valeurs): ?array
    {
        if ($valeurs === null) {
            return null;
        }
        $interdites = [
            'password',
            'password_confirmation',
            'remember_token',
            'cle_aes_chiffree',
            'cle_privee_signature_chiffree',
            'token',
        ];

        return array_diff_key($valeurs, array_flip($interdites));
    }

    private function exploitationDe(?Model $entite, ?User $utilisateur): ?int
    {
        $id = $entite?->getAttribute('exploitation_id');
        if ($id !== null) {
            return (int) $id;
        }

        return $utilisateur?->exploitation_id;
    }
}
