<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Point d'entree des donnees de demonstration.
 *
 * WithoutModelEvents n'est volontairement pas utilise : les evenements
 * participent au comportement de l'application (alertes de stock, delai
 * d'attente), et un jeu de demonstration qui les court-circuiterait
 * donnerait une base dans un etat impossible a obtenir normalement.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemonstrationSeeder::class);
    }
}
