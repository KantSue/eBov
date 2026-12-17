<?php

namespace Database\Factories;

use App\Models\Campagne;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class RecetteFactory extends Factory
{
    public function definition(): array
    {
        $quantite = fake()->randomFloat(2, 80, 400);
        $prix = fake()->randomFloat(2, 1200, 1800);

        return [
            'exploitation_id' => fn (array $attributs) => Client::find($attributs['client_id'])?->exploitation_id,
            'campagne_id' => Campagne::factory(),
            'client_id' => Client::factory(),
            'bovin_id' => null,
            'user_id' => User::factory()->state(['role' => 'comptable']),
            'type' => 'lait',
            'date' => Carbon::today(),
            'quantite' => $quantite,
            'prix_unitaire' => $prix,
            'montant' => round($quantite * $prix, 2),
            'statut' => 'brouillon',
            'mode_paiement' => null,
            'reference_paiement' => null,
        ];
    }

    public function payee(): static
    {
        return $this->state([
            'statut' => 'payee',
            'mode_paiement' => 'mobile_money',
            'reference_paiement' => 'MVOLA-'.fake()->numerify('##########'),
        ]);
    }

    public function venteAnimal(float $montant = 3200000): static
    {
        return $this->state([
            'type' => 'animal',
            'quantite' => 1,
            'prix_unitaire' => $montant,
            'montant' => $montant,
        ]);
    }
}
