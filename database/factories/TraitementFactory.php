<?php

namespace Database\Factories;

use App\Models\Bovin;
use App\Models\Campagne;
use App\Models\Intrant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class TraitementFactory extends Factory
{
    public function definition(): array
    {
        $date = Carbon::today()->subDays(fake()->numberBetween(0, 20));
        $delai = 3;

        return [
            'exploitation_id' => fn (array $attributs) => Bovin::find($attributs['bovin_id'])?->exploitation_id,
            'bovin_id' => Bovin::factory(),
            'campagne_id' => Campagne::factory(),
            'intrant_id' => Intrant::factory()->medicament($delai),
            'user_id' => User::factory()->state(['role' => 'veterinaire']),
            'date' => $date,
            'motif' => fake()->randomElement(['Mammite clinique', 'Boiterie', 'Fievre', 'Diarrhee']),
            'diagnostic' => fake()->sentence(8),
            'dose' => '2 doses, matin et soir',
            'cout' => fake()->randomFloat(2, 15000, 90000),
            'delai_attente_jours' => $delai,
            'fin_delai_attente' => $date->copy()->addDays($delai),
        ];
    }

    public function delaiEnCours(int $jours = 4): static
    {
        $date = Carbon::today();

        return $this->state([
            'date' => $date,
            'delai_attente_jours' => $jours,
            'fin_delai_attente' => $date->copy()->addDays($jours),
        ]);
    }

    public function delaiTermine(): static
    {
        $date = Carbon::today()->subDays(30);

        return $this->state([
            'date' => $date,
            'delai_attente_jours' => 3,
            'fin_delai_attente' => $date->copy()->addDays(3),
        ]);
    }
}
