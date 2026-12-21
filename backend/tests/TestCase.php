<?php

namespace Tests;

use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\UniteProduction;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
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

    protected function membre(Exploitation $exploitation, string $role): User
    {
        return User::factory()->create([
            'exploitation_id' => $exploitation->id,
            'role' => $role,
        ]);
    }
}
