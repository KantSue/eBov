<?php

namespace Database\Factories;

use App\Models\Bovin;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\Prediction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Prediction>
 */
class PredictionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exploitation_id' => Exploitation::factory(),
            'type' => 'production',
            'bovin_id' => null,
            'intrant_id' => null,
            'date_prevue' => Carbon::tomorrow(),
            'valeur_predite' => fake()->randomFloat(2, 8, 20),
            'valeur_observee' => null,
            'anomalie' => false,
            'score' => null,
            'version_modele' => 'simule-0.1',
            'traitee' => false,
        ];
    }

    public function pourBovin(?Bovin $bovin = null): static
    {
        return $this->state(function (array $attributs) use ($bovin): array {
            $bovin ??= Bovin::factory()->create();

            return [
                'bovin_id' => $bovin->id,
                'exploitation_id' => $bovin->exploitation_id,
            ];
        });
    }

    /** Baisse anormale detectee : c'est l'alerte precoce de sante. */
    public function anomalie(float $score = 0.35): static
    {
        return $this->state([
            'type' => 'anomalie',
            'anomalie' => true,
            'score' => $score,
            'date_prevue' => Carbon::today(),
        ]);
    }

    public function ruptureStock(?Intrant $intrant = null): static
    {
        return $this->state(function (array $attributs) use ($intrant): array {
            $intrant ??= Intrant::factory()->create();

            return [
                'type' => 'rupture_stock',
                'intrant_id' => $intrant->id,
                'exploitation_id' => $intrant->exploitation_id,
                'date_prevue' => Carbon::today()->addDays(5),
                'valeur_predite' => 0,
            ];
        });
    }

    public function traitee(): static
    {
        return $this->state(['traitee' => true]);
    }
}
