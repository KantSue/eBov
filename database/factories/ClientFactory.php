<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Exploitation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exploitation_id' => Exploitation::factory(),
            'nom' => fake()->randomElement(['Laiterie', 'Collecte', 'Fromagerie']).' '.fake()->unique()->city(),
            'type' => 'laiterie',
            'telephone' => '+261 '.fake()->numerify('## ## ### ##'),
            'adresse' => fake()->streetAddress(),
            'actif' => true,
        ];
    }

    public function particulier(): static
    {
        return $this->state([
            'nom' => fake()->name(),
            'type' => 'particulier',
        ]);
    }

    public function collecteur(): static
    {
        return $this->state(['type' => 'collecteur']);
    }

    public function inactif(): static
    {
        return $this->state(['actif' => false]);
    }
}
