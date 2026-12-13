<?php

namespace App\Policies;

use App\Models\User;

/**
 * Comptes de l'equipe.
 *
 * Deux garde-fous que l'on retrouve dans toute gestion de comptes, et dont
 * l'absence se paie cher :
 *  - personne ne modifie son propre role, sinon le controle d'acces ne vaut
 *    plus rien ;
 *  - personne ne desactive son propre compte, pour eviter qu'une
 *    exploitation se retrouve sans gerant.
 */
class UserPolicy extends PolicyBase
{
    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->aLeRole(User::ROLES_ADMINISTRATEURS);
    }

    public function view(User $utilisateur, User $cible): bool
    {
        return $utilisateur->id === $cible->id
            || ($this->memeExploitation($utilisateur, $cible)
                && $utilisateur->aLeRole(User::ROLES_ADMINISTRATEURS));
    }

    public function create(User $utilisateur): bool
    {
        return $utilisateur->estGerant();
    }

    public function update(User $utilisateur, User $cible): bool
    {
        return $this->memeExploitation($utilisateur, $cible) && $utilisateur->estGerant();
    }

    /** Changer un role est l'acte le plus sensible de la gestion d'equipe. */
    public function changerRole(User $utilisateur, User $cible): bool
    {
        return $utilisateur->id !== $cible->id && $this->update($utilisateur, $cible);
    }

    public function desactiver(User $utilisateur, User $cible): bool
    {
        return $utilisateur->id !== $cible->id && $this->update($utilisateur, $cible);
    }

    /**
     * On desactive, on ne supprime pas : les traites, soins et activites
     * d'un ancien salarie portent son nom, et doivent rester attribuables.
     */
    public function delete(User $utilisateur, User $cible): bool
    {
        return false;
    }
}
