<?php

namespace Tests\Feature;

use App\Models\Bovin;
use App\Models\Intrant;
use App\Models\Production;
use App\Services\ServiceProduction;
use App\Services\ServiceTraitement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Regle metier : le lait d'une vache sous delai d'attente n'est pas
 * collectable.
 *
 * C'est la regle de securite sanitaire du projet, et elle ne peut pas
 * reposer sur la vigilance du trayeur : livrer du lait contenant des
 * residus d'antibiotique fait refuser toute la citerne de la laiterie, pas
 * seulement les litres de la vache concernee. La saisie doit donc ecarter
 * le lait d'elle-meme.
 */
class DelaiAttenteLaitTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_lait_est_ecarte_pendant_le_delai_d_attente(): void
    {
        ['exploitation' => $exploitation, 'campagne' => $campagne, 'unite' => $unite] = $this->exploitationComplete();

        $veterinaire = $this->membre($exploitation, 'veterinaire');
        Auth::login($veterinaire);

        $vache = Bovin::factory()->enLactationDepuis(90)->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $unite->id,
        ]);

        $medicament = Intrant::factory()->medicament(4)->create([
            'exploitation_id' => $exploitation->id,
        ]);

        app(ServiceTraitement::class)->enregistrer($vache, [
            'campagne_id' => $campagne->id,
            'intrant_id' => $medicament->id,
            'date' => Carbon::today()->toDateString(),
            'motif' => 'Mammite',
            'diagnostic' => 'Quartier avant droit',
            'cout' => 50000,
            'quantite_utilisee' => 2,
        ]);

        $production = app(ServiceProduction::class)->enregistrer($campagne, $vache, [
            'date' => Carbon::today()->addDays(2)->toDateString(),
            'moment' => 'matin',
            'litres' => 14.5,
        ]);

        $this->assertTrue($production->lait_ecarte, 'Le lait trait pendant le delai doit etre ecarte.');
        $this->assertNotNull($production->motif_ecart);
        $this->assertStringContainsString('attente', $production->motif_ecart);
    }

    public function test_le_lait_redevient_collectable_apres_le_delai(): void
    {
        ['exploitation' => $exploitation, 'campagne' => $campagne, 'unite' => $unite] = $this->exploitationComplete();

        $veterinaire = $this->membre($exploitation, 'veterinaire');
        Auth::login($veterinaire);

        $vache = Bovin::factory()->enLactationDepuis(90)->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $unite->id,
        ]);

        $medicament = Intrant::factory()->medicament(3)->create([
            'exploitation_id' => $exploitation->id,
        ]);

        app(ServiceTraitement::class)->enregistrer($vache, [
            'campagne_id' => $campagne->id,
            'intrant_id' => $medicament->id,
            'date' => Carbon::today()->subDays(20)->toDateString(),
            'motif' => 'Boiterie',
            'cout' => 30000,
            'quantite_utilisee' => 1,
        ]);

        $production = app(ServiceProduction::class)->enregistrer($campagne, $vache, [
            'date' => Carbon::today()->toDateString(),
            'moment' => 'matin',
            'litres' => 13.0,
        ]);

        $this->assertFalse($production->lait_ecarte);
        $this->assertNull($production->motif_ecart);
    }

    /**
     * Le volume collectable est le chiffre que l'eleveur annonce a la
     * laiterie : le lait ecarte doit en etre absent, sinon la regle ne sert
     * a rien en pratique.
     */
    public function test_le_volume_collectable_exclut_le_lait_ecarte(): void
    {
        ['exploitation' => $exploitation, 'campagne' => $campagne, 'unite' => $unite] = $this->exploitationComplete();

        $trayeur = $this->membre($exploitation, 'trayeur');
        Auth::login($trayeur);

        $saine = Bovin::factory()->enLactationDepuis(80)->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $unite->id,
        ]);

        $traitee = Bovin::factory()->enLactationDepuis(80)->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $unite->id,
        ]);

        $medicament = Intrant::factory()->medicament(5)->create([
            'exploitation_id' => $exploitation->id,
        ]);

        app(ServiceTraitement::class)->enregistrer($traitee, [
            'campagne_id' => $campagne->id,
            'intrant_id' => $medicament->id,
            'date' => Carbon::today()->toDateString(),
            'motif' => 'Fievre',
            'cout' => 0,
            'quantite_utilisee' => 1,
        ]);

        foreach ([$saine, $traitee] as $vache) {
            app(ServiceProduction::class)->enregistrer($campagne, $vache, [
                'date' => Carbon::today()->toDateString(),
                'moment' => 'matin',
                'litres' => 10.0,
            ]);
        }

        $collectable = app(ServiceProduction::class)->volumeCollectable(
            $exploitation->id,
            Carbon::today()->toDateString(),
        );

        $this->assertSame(10.0, $collectable, 'Seule la vache saine entre dans le volume livrable.');

        $trait = (float) Production::withoutGlobalScopes()
            ->where('exploitation_id', $exploitation->id)
            ->sum('litres');

        $this->assertSame(20.0, $trait, 'Le lait ecarte reste trace, il est seulement exclu du livrable.');
    }
}
