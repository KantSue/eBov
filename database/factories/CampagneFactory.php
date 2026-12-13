<?php

namespace Database\Factories;

use App\Models\Campagne;
use App\Models\UniteProduction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Campagne>
 */
class CampagneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $debut = Carbon::parse(fake()->dateTimeBetween('-10 months', '-1 month'));

        return [
            'exploitation_id' => fn (array $attributs) => UniteProduction::find($attributs['unite_production_id'])?->exploitation_id,
            'unite_production_id' => UniteProduction::factory(),
            'nom' => 'Campagne lait '.$debut->year.'-'.$debut->format('m'),
            'type_production' => 'lait',
            'date_debut' => $debut,
            'date_fin_prevue' => $debut->copy()->addMonths(10),
            'date_fin_reelle' => null,
            'statut' => 'en_cours',
            'objectif_litres' => fake()->numberBetween(20000, 90000),
        ];
    }

    public function cloturee(): static
    {
        return $this->state(fn (array $attributs) => [
            'statut' => 'cloturee',
            'date_fin_reelle' => $attributs['date_fin_prevue'],
        ]);
    }

    public function planifiee(): static
    {
        return $this->state(['statut' => 'planifiee']);
    }
}
