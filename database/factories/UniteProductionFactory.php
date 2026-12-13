<?php

namespace Database\Factories;

use App\Models\Exploitation;
use App\Models\UniteProduction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UniteProduction>
 */
class UniteProductionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(['etable', 'paturage', 'nurserie', 'salle_traite', 'autre']);

        return [
            'exploitation_id' => Exploitation::factory(),
            'code' => strtoupper(fake()->unique()->bothify('U-###')),
            'nom' => ucfirst($type).' '.fake()->numberBetween(1, 9),
            'type' => $type,
            'capacite' => $type === 'paturage' ? null : fake()->numberBetween(20, 120),
            'superficie_ha' => $type === 'paturage' ? fake()->randomFloat(2, 1, 40) : null,
            'localisation' => fake()->city(),
            'etat' => 'active',
            'date_creation' => fake()->dateTimeBetween('-5 years', '-6 months'),
        ];
    }

    public function etable(): static
    {
        return $this->state([
            'type' => 'etable',
            'capacite' => 60,
            'superficie_ha' => null,
        ]);
    }

    public function salleDeTraite(): static
    {
        return $this->state([
            'type' => 'salle_traite',
            'capacite' => 12,
            'superficie_ha' => null,
        ]);
    }
}
