<?php

namespace Database\Factories;

use App\Models\Exploitation;
use App\Models\Intrant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Intrant>
 */
class IntrantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exploitation_id' => Exploitation::factory(),
            'nom' => fake()->unique()->randomElement([
                'Provende laitiere', 'Tourteau de coton', 'Son de riz', 'Pierre a lecher',
                'Foin de brachiaria', 'Mais concasse', 'Melasse',
            ]).' '.fake()->unique()->numerify('#'),
            'categorie' => 'aliment',
            'unite' => 'kg',
            'quantite_disponible' => fake()->randomFloat(2, 100, 2000),
            'seuil_alerte' => 150,
            'cout_unitaire_moyen' => fake()->randomFloat(2, 800, 3500),
            'delai_attente_lait_jours' => 0,
        ];
    }

    /**
     * Un medicament impose un delai d'attente : le lait trait pendant ce
     * delai n'est pas collectable. C'est l'etat a utiliser pour eprouver
     * cette regle.
     */
    public function medicament(int $delaiJours = 3): static
    {
        return $this->state([
            'nom' => 'Oxytetracycline '.fake()->unique()->numerify('##'),
            'categorie' => 'medicament',
            'unite' => 'dose',
            'quantite_disponible' => 40,
            'seuil_alerte' => 10,
            'cout_unitaire_moyen' => 12000,
            'delai_attente_lait_jours' => $delaiJours,
        ]);
    }

    public function vaccin(): static
    {
        return $this->state([
            'nom' => 'Vaccin charbon '.fake()->unique()->numerify('##'),
            'categorie' => 'vaccin',
            'unite' => 'dose',
            'delai_attente_lait_jours' => 0,
        ]);
    }

    /** Stock deja sous le seuil : utile pour declencher l'alerte. */
    public function enAlerte(): static
    {
        return $this->state([
            'quantite_disponible' => 20,
            'seuil_alerte' => 150,
        ]);
    }

    public function vide(): static
    {
        return $this->state(['quantite_disponible' => 0]);
    }
}
