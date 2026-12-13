<?php

namespace Database\Factories;

use App\Models\Bovin;
use App\Models\UniteProduction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Bovin>
 */
class BovinFactory extends Factory
{
    /** Races presentes dans les elevages laitiers malgaches. */
    public const RACES = ['Pie Rouge Norvegienne', 'Holstein', 'Montbeliarde', 'Zebu malgache', 'Croisee'];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $naissance = Carbon::parse(fake()->dateTimeBetween('-9 years', '-3 years'));

        return [
            'exploitation_id' => fn (array $attributs) => UniteProduction::find($attributs['unite_production_id'])?->exploitation_id,
            'unite_production_id' => UniteProduction::factory(),
            'mere_id' => null,
            'numero_boucle' => 'MG'.fake()->unique()->numerify('######'),
            'nom' => fake()->firstNameFemale(),
            'race' => fake()->randomElement(self::RACES),
            'sexe' => 'F',
            'date_naissance' => $naissance,
            'statut' => 'en_lactation',
            'rang_lactation' => fake()->numberBetween(1, 5),
            'date_dernier_velage' => Carbon::today()->subDays(fake()->numberBetween(20, 280)),
            'prix_acquisition' => fake()->numberBetween(1500000, 4500000),
        ];
    }

    /**
     * Vache en lactation a un stade donne : c'est le jour depuis le velage
     * qui commande la courbe de lactation, donc la production attendue.
     */
    public function enLactationDepuis(int $jours): static
    {
        return $this->state([
            'statut' => 'en_lactation',
            'sexe' => 'F',
            'date_dernier_velage' => Carbon::today()->subDays($jours),
        ]);
    }

    public function tarie(): static
    {
        return $this->state([
            'statut' => 'tarie',
            'sexe' => 'F',
            'date_dernier_velage' => Carbon::today()->subDays(320),
        ]);
    }

    public function genisse(): static
    {
        return $this->state([
            'statut' => 'genisse',
            'sexe' => 'F',
            'date_naissance' => Carbon::today()->subMonths(14),
            'rang_lactation' => 0,
            'date_dernier_velage' => null,
        ]);
    }

    public function male(): static
    {
        return $this->state([
            'sexe' => 'M',
            'statut' => 'veau',
            'nom' => fake()->firstNameMale(),
            'rang_lactation' => 0,
            'date_dernier_velage' => null,
            'date_naissance' => Carbon::today()->subMonths(5),
        ]);
    }

    public function vendue(): static
    {
        return $this->state(['statut' => 'vendue']);
    }
}
