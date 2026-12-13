<?php

namespace App\Policies;

use App\Models\Traitement;
use App\Models\User;

/**
 * Module sanitaire : qui soigne et qui lit les diagnostics.
 *
 * Le diagnostic est une donnee medicale chiffree. Le comptable et le
 * trayeur voient qu'un animal est traite, et jusqu'a quand son lait est
 * ecarte, mais pas ce dont il souffre : ils n'en ont pas besoin pour leur
 * travail, et une donnee que personne n'a besoin de lire ne doit pas etre
 * lisible.
 */
class TraitementPolicy extends PolicyBase
{
    private const SOIGNANTS = ['gerant', 'responsable_elevage', 'veterinaire'];

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Traitement $traitement): bool
    {
        return $this->memeExploitation($utilisateur, $traitement);
    }

    /**
     * Capacite distincte de view : elle commande l'affichage du diagnostic
     * dans TraitementResource.
     */
    public function voirDiagnostic(User $utilisateur, Traitement $traitement): bool
    {
        return $this->autorise($utilisateur, $traitement, self::SOIGNANTS);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::SOIGNANTS);
    }

    /**
     * Un traitement est chaine : le modifier casserait son empreinte, et
     * raccourcir un delai d'attente apres coup est precisement la fraude
     * que le chainage doit rendre impossible.
     */
    public function update(User $utilisateur, Traitement $traitement): bool
    {
        return false;
    }

    public function delete(User $utilisateur, Traitement $traitement): bool
    {
        return false;
    }
}
