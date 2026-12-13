<?php

namespace App\Policies;

use App\Models\Campagne;
use App\Models\User;

/**
 * Cycles de production.
 *
 * Une campagne cloturee ne se rouvre pas : ses resultats ont pu servir de
 * base a une comparaison ou a une declaration, les rejouer apres coup
 * rendrait ces chiffres incertains.
 */
class CampagnePolicy extends PolicyBase
{
    private const GESTIONNAIRES = ['gerant', 'responsable_elevage'];

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Campagne $campagne): bool
    {
        return $this->memeExploitation($utilisateur, $campagne);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::GESTIONNAIRES);
    }

    public function update(User $utilisateur, Campagne $campagne): bool
    {
        return $campagne->estOuverte()
            && $this->autorise($utilisateur, $campagne, self::GESTIONNAIRES);
    }

    public function cloturer(User $utilisateur, Campagne $campagne): bool
    {
        return $campagne->estOuverte()
            && $this->autorise($utilisateur, $campagne, self::GESTIONNAIRES);
    }

    /** Supprimable seulement tant qu'elle n'a rien enregistre. */
    public function delete(User $utilisateur, Campagne $campagne): bool
    {
        return $this->autorise($utilisateur, $campagne, ['gerant'])
            && ! $campagne->productions()->exists()
            && ! $campagne->activites()->exists();
    }

    /** Les montants d'une campagne ne regardent pas tous les roles. */
    public function voirResultatsFinanciers(User $utilisateur, Campagne $campagne): bool
    {
        return $this->autorise($utilisateur, $campagne, User::ROLES_FINANCIERS);
    }
}
