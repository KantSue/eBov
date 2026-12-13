<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Socle commun des policies.
 *
 * Deux controles s'y superposent, et il faut les deux :
 *
 *  1. l'appartenance. Un utilisateur de l'exploitation A ne touche jamais a
 *     une donnee de l'exploitation B. Le scope global de Eloquent masque
 *     deja ces lignes, mais s'y fier seul serait imprudent : un
 *     withoutGlobalScopes() oublie dans un service suffirait a ouvrir une
 *     breche. La policy est la seconde serrure.
 *
 *  2. le role. Meme dans sa propre exploitation, un trayeur ne modifie pas
 *     une facture.
 *
 * Masquer un bouton dans l'interface Angular ne protege rien : le serveur
 * refuse, c'est tout ce qui compte.
 */
abstract class PolicyBase
{
    /**
     * Le super-admin supervise la plateforme : il traverse les
     * exploitations, mais chacun de ses passages est journalise.
     */
    public function before(User $utilisateur, string $capacite): ?bool
    {
        if (! $utilisateur->actif) {
            return false;
        }

        return $utilisateur->estSuperAdmin() ? true : null;
    }

    /**
     * Vrai si l'utilisateur et la ressource relevent de la meme exploitation.
     */
    protected function memeExploitation(User $utilisateur, Model $ressource): bool
    {
        $id = $ressource->getAttribute('exploitation_id');

        return $id !== null && (int) $id === (int) $utilisateur->exploitation_id;
    }

    /**
     * Vrai si l'utilisateur porte l'un des roles donnes.
     *
     * @param  list<string>  $roles
     */
    protected function aUnRole(User $utilisateur, array $roles): bool
    {
        return in_array($utilisateur->role, $roles, true);
    }

    /**
     * Raccourci : bonne exploitation et bon role.
     *
     * @param  list<string>  $roles
     */
    protected function autorise(User $utilisateur, Model $ressource, array $roles): bool
    {
        return $this->memeExploitation($utilisateur, $ressource) && $this->aUnRole($utilisateur, $roles);
    }
}
