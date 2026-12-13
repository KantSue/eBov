<?php

namespace Database\Factories;

use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<MouvementStock>
 */
class MouvementStockFactory extends Factory
{
    /**
     * Cette factory ecrit une ligne de mouvement, elle ne recalcule pas le
     * stock : dans l'application, c'est ServiceStock qui tient les deux
     * ensemble sous verrou. On l'utilise pour poser un historique, pas
     * pour simuler une entree ou une sortie reelle.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantite = fake()->randomFloat(2, 50, 500);

        return [
            'exploitation_id' => fn (array $attributs) => Intrant::find($attributs['intrant_id'])?->exploitation_id,
            'intrant_id' => Intrant::factory(),
            'campagne_id' => null,
            'activite_id' => null,
            'user_id' => User::factory()->state(['role' => 'responsable_elevage']),
            'type' => 'entree',
            'quantite' => $quantite,
            'quantite_apres' => $quantite,
            'cout_unitaire' => fake()->randomFloat(2, 800, 3500),
            'date' => Carbon::today()->subDays(fake()->numberBetween(0, 45)),
            'date_peremption' => Carbon::today()->addMonths(8),
            'motif' => 'Livraison fournisseur',
        ];
    }

    public function consommation(float $quantite = 40): static
    {
        return $this->state([
            'type' => 'consommation',
            'quantite' => $quantite,
            'motif' => 'Ration du jour',
            'date_peremption' => null,
        ]);
    }

    public function initial(): static
    {
        return $this->state([
            'type' => 'initial',
            'motif' => 'Stock de depart',
        ]);
    }
}
