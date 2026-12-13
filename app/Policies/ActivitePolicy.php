<?php

namespace App\Policies;

use App\Models\Activite;
use App\Models\User;

/**
 * Journal des operations techniques.
 *
 * C'est la table ou chacun ecrit : le trayeur note un nettoyage, le
 * veterinaire une vaccination, le responsable une insemination. La
 * correction, elle, reste bornee dans le temps et limitee a son auteur :
 * on corrige une faute de frappe le jour meme, on ne reecrit pas le journal
 * de la semaine derniere.
 */
class ActivitePolicy extends PolicyBase
{
    /** Au-dela, l'activite fait partie de l'historique. */
    private const HEURES_DE_CORRECTION = 24;

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Activite $activite): bool
    {
        return $this->memeExploitation($utilisateur, $activite);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, [
            'gerant',
            'responsable_elevage',
            'trayeur',
            'veterinaire',
        ]);
    }

    public function update(User $utilisateur, Activite $activite): bool
    {
        if (! $this->memeExploitation($utilisateur, $activite)) {
            return false;
        }

        if ($this->aUnRole($utilisateur, ['gerant', 'responsable_elevage'])) {
            return true;
        }

        return $activite->user_id === $utilisateur->id
            && $activite->created_at->diffInHours(now()) < self::HEURES_DE_CORRECTION;
    }

    public function delete(User $utilisateur, Activite $activite): bool
    {
        return $this->autorise($utilisateur, $activite, ['gerant', 'responsable_elevage']);
    }
}
