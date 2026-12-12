<?php

namespace App\Services;

use App\Models\JournalAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

/**
 * Ecrit la piste d'audit de l'application.
 *
 * On ne journalise pas tout : seulement ce qui compte en cas de litige, soit
 * les operations metier sensibles, les connexions et les refus d'acces. Un
 * journal qui enregistre chaque lecture devient illisible et personne ne le
 * consulte plus, ce qui revient a ne pas en avoir.
 *
 * Chaque ligne est chainee en HMAC par le modele : effacer une trace casse
 * la chaine et se voit.
 */
class ServiceAudit
{
    /**
     * Journalise une operation sur une entite metier.
     *
     * @param  array<string, mixed>|null  $anciennes
     * @param  array<string, mixed>|null  $nouvelles
     */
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

    /**
     * Trace une tentative d'acces refusee. Doublee d'une entree dans les
     * logs applicatifs : une rafale de refus signale une attaque en cours,
     * et on veut la voir sans ouvrir la base.
     */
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

    /**
     * Ote des valeurs journalisees ce qui ne doit jamais s'y trouver.
     * Le journal est lisible par le gerant : y recopier un mot de passe ou
     * une cle annulerait le benefice du chiffrement.
     *
     * @param  array<string, mixed>|null  $valeurs
     * @return array<string, mixed>|null
     */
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

        // Un super-admin n'appartient a aucune exploitation : sa ligne ira
        // dans la chaine de la plateforme.
        return $utilisateur?->exploitation_id;
    }
}
