<?php

namespace Database\Factories;

use App\Models\Bovin;
use App\Models\Campagne;
use App\Models\Production;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Production>
 */
class ProductionFactory extends Factory
{
    /**
     * Une traite enregistree par la factory passe par le modele, donc par
     * le chainage d'empreintes : la ligne produite est deja scellee, et
     * verifiable par ServiceIntegrite sans traitement supplementaire.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exploitation_id' => fn (array $attributs) => Bovin::find($attributs['bovin_id'])?->exploitation_id,
            'bovin_id' => Bovin::factory(),
            'campagne_id' => Campagne::factory(),
            'user_id' => User::factory()->state(['role' => 'trayeur']),
            'date' => Carbon::today(),
            'moment' => 'matin',
            'litres' => fake()->randomFloat(2, 6, 18),
            'lait_ecarte' => false,
            'motif_ecart' => null,
            'taux_matiere_grasse' => fake()->randomFloat(2, 3.4, 4.6),
            'taux_proteine' => fake()->randomFloat(2, 3.0, 3.6),
        ];
    }

    public function leSoir(): static
    {
        return $this->state(['moment' => 'soir']);
    }

    public function le(string $date, string $moment = 'matin'): static
    {
        return $this->state([
            'date' => Carbon::parse($date),
            'moment' => $moment,
        ]);
    }

    public function de(float $litres): static
    {
        return $this->state(['litres' => $litres]);
    }

    public function ecartee(string $motif = 'Delai d\'attente en cours'): static
    {
        return $this->state([
            'lait_ecarte' => true,
            'motif_ecart' => $motif,
        ]);
    }
}
