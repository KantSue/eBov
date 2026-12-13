<?php

namespace Tests;

use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\UniteProduction;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Monte une exploitation complete et prete a l'emploi : son trousseau
     * de cles, une unite de production, une campagne ouverte et un gerant.
     *
     * Presque chaque test en a besoin, et le trousseau n'est pas
     * optionnel : sans lui, aucune colonne chiffree ni aucune empreinte ne
     * peut etre calculee.
     *
     * @return array{exploitation: Exploitation, unite: UniteProduction, campagne: Campagne, gerant: User}
     */
    protected function exploitationComplete(string $nom = 'Ferme de test'): array
    {
        $exploitation = Exploitation::factory()->create(['nom' => $nom]);

        $unite = UniteProduction::factory()->etable()->create([
            'exploitation_id' => $exploitation->id,
        ]);

        $campagne = Campagne::factory()->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $unite->id,
        ]);

        $gerant = User::factory()->gerant()->create([
            'exploitation_id' => $exploitation->id,
        ]);

        return compact('exploitation', 'unite', 'campagne', 'gerant');
    }

    /**
     * Cree un membre d'equipe d'un role donne dans une exploitation.
     */
    protected function membre(Exploitation $exploitation, string $role): User
    {
        return User::factory()->create([
            'exploitation_id' => $exploitation->id,
            'role' => $role,
        ]);
    }
}
