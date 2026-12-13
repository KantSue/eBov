<?php

namespace App\Policies;

use App\Models\Bovin;
use App\Models\User;

/**
 * Fiches du troupeau.
 *
 * Tout le monde consulte, peu de monde modifie : un trayeur a besoin de
 * reconnaitre la vache 042 et de voir si son lait est ecarte, mais changer
 * son statut ou sa genealogie releve de la conduite d'elevage.
 */
class BovinPolicy extends PolicyBase
{
    private const ELEVEURS = ['gerant', 'responsable_elevage'];

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Bovin $bovin): bool
    {
        return $this->memeExploitation($utilisateur, $bovin);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::ELEVEURS);
    }

    public function update(User $utilisateur, Bovin $bovin): bool
    {
        return $this->autorise($utilisateur, $bovin, self::ELEVEURS);
    }

    /**
     * Un animal ne se supprime pas : il sort du troupeau par un changement
     * de statut (vendue, morte, reformee), qui conserve son historique de
     * production et de soins. Effacer la fiche effacerait la tracabilite.
     */
    public function delete(User $utilisateur, Bovin $bovin): bool
    {
        return false;
    }
}
