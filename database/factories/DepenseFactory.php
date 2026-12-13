<?php

namespace Database\Factories;

use App\Models\Campagne;
use App\Models\Depense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Depense>
 */
class DepenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exploitation_id' => fn (array $attributs) => Campagne::find($attributs['campagne_id'])?->exploitation_id,
            'campagne_id' => Campagne::factory(),
            'activite_id' => null,
            'traitement_id' => null,
            'user_id' => User::factory()->state(['role' => 'comptable']),
            'categorie' => fake()->randomElement(Depense::CATEGORIES),
            'date' => Carbon::today()->subDays(fake()->numberBetween(0, 60)),
            'montant' => fake()->randomFloat(2, 20000, 900000),
            'description' => fake()->sentence(5),
        ];
    }

    public function alimentation(): static
    {
        return $this->state([
            'categorie' => 'alimentation',
            'description' => 'Achat de provende laitiere',
        ]);
    }

    public function veterinaire(): static
    {
        return $this->state([
            'categorie' => 'veterinaire',
            'description' => 'Soin veterinaire',
        ]);
    }
}
