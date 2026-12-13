<?php

namespace App\Policies;

use App\Models\Intrant;
use App\Models\User;

/**
 * Stocks et intrants.
 *
 * La distinction utile ici est entre consommer et ajuster. Un trayeur ou un
 * veterinaire sortent du stock dans le cours normal de leur travail ; seul
 * un responsable corrige un solde apres inventaire, parce qu'un ajustement
 * est le seul mouvement qui peut faire disparaitre une quantite sans
 * justification physique.
 */
class IntrantPolicy extends PolicyBase
{
    private const GESTIONNAIRES = ['gerant', 'responsable_elevage'];

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Intrant $intrant): bool
    {
        return $this->memeExploitation($utilisateur, $intrant);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::GESTIONNAIRES);
    }

    public function update(User $utilisateur, Intrant $intrant): bool
    {
        return $this->autorise($utilisateur, $intrant, self::GESTIONNAIRES);
    }

    public function delete(User $utilisateur, Intrant $intrant): bool
    {
        return $this->autorise($utilisateur, $intrant, ['gerant']);
    }

    /** Entree en stock : reception d'une livraison. */
    public function entrer(User $utilisateur, Intrant $intrant): bool
    {
        return $this->autorise($utilisateur, $intrant, self::GESTIONNAIRES);
    }

    /** Sortie ordinaire : distribution d'aliment, administration d'un soin. */
    public function consommer(User $utilisateur, Intrant $intrant): bool
    {
        return $this->autorise($utilisateur, $intrant, [
            'gerant',
            'responsable_elevage',
            'trayeur',
            'veterinaire',
        ]);
    }

    /** Correction apres inventaire : trace, et reservee. */
    public function ajuster(User $utilisateur, Intrant $intrant): bool
    {
        return $this->autorise($utilisateur, $intrant, self::GESTIONNAIRES);
    }
}
