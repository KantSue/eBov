<?php

namespace Database\Factories;

use App\Models\Activite;
use App\Models\Campagne;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activite>
 */
class ActiviteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exploitation_id' => fn (array $attributs) => Campagne::find($attributs['campagne_id'])?->exploitation_id,
            'campagne_id' => Campagne::factory(),
            'bovin_id' => null,
            // L'auteur par defaut n'est rattache a aucune exploitation : les
            // tests qui verifient l'isolation passent toujours leur propre
            // utilisateur, et la colonne est nullable.
            'user_id' => User::factory()->state(['role' => 'responsable_elevage']),
            'type' => 'alimentation',
            'date' => fake()->dateTimeBetween('-2 months', 'now'),
            'description' => fake()->sentence(6),
            'valeur_numerique' => null,
            'cout' => fake()->randomFloat(2, 5000, 80000),
        ];
    }

    public function pesee(float $kilos): static
    {
        return $this->state([
            'type' => 'pesee',
            'description' => 'Pesee mensuelle',
            'valeur_numerique' => $kilos,
            'cout' => null,
        ]);
    }

    public function vaccination(): static
    {
        return $this->state([
            'type' => 'vaccination',
            'description' => 'Vaccination annuelle',
            'valeur_numerique' => null,
        ]);
    }

    public function velage(): static
    {
        return $this->state([
            'type' => 'velage',
            'description' => 'Velage sans complication',
            'cout' => null,
        ]);
    }
}
