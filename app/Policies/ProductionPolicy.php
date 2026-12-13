<?php

namespace App\Policies;

use App\Models\Production;
use App\Models\User;

/**
 * Qui saisit et qui consulte les traites.
 *
 * La regle importante n'est pas qui peut ecrire, mais que personne ne peut
 * modifier : une traite est scellee par sa chaine HMAC, la reecrire
 * reviendrait a detruire la preuve. La correction passe par une annulation
 * tracee, reservee aux responsables.
 */
class ProductionPolicy extends PolicyBase
{
    /** Roles qui tiennent le seau. */
    private const SAISIE = ['gerant', 'responsable_elevage', 'trayeur'];

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Production $production): bool
    {
        return $this->memeExploitation($utilisateur, $production);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::SAISIE);
    }

    /**
     * Toujours refuse, quel que soit le role : l'immuabilite n'est pas une
     * question de droits mais de preuve.
     */
    public function update(User $utilisateur, Production $production): bool
    {
        return false;
    }

    /**
     * Supprimer une traite casserait la chaine et rendrait toutes les
     * suivantes invalides. L'annulation la remplace.
     */
    public function delete(User $utilisateur, Production $production): bool
    {
        return false;
    }

    public function annuler(User $utilisateur, Production $production): bool
    {
        return $this->autorise($utilisateur, $production, ['gerant', 'responsable_elevage']);
    }
}
