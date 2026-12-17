<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Bovin;
use App\Models\Depense;
use App\Models\Intrant;
use App\Models\PartAlimentation;
use App\Models\UniteProduction;
use App\Services\ServiceProduction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AlimentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_distribution_individuelle_sort_le_stock_et_porte_tout_le_cout(): void
    {
        ['campagne' => $campagne, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();
        $vache = $this->vache($unite);
        $aliment = $this->aliment($unite, 500, 2000);

        $this->actingAs($gerant, 'sanctum')
            ->postJson('/api/v1/activites', [
                'campagne_id' => $campagne->id,
                'bovin_id' => $vache->id,
                'type' => 'alimentation',
                'date' => Carbon::today()->toDateString(),
                'intrant_id' => $aliment->id,
                'quantite' => 12.5,

                'cout' => 1,
            ])
            ->assertCreated()
            ->assertJsonPath('quantite', 12.5)
            ->assertJsonPath('cout', 25000)
            ->assertJsonPath('animaux_nourris', 1);
        $this->assertSame('487.50', $aliment->refresh()->quantite_disponible);

        $depense = Depense::sole();
        $this->assertSame('alimentation', $depense->categorie);
        $this->assertSame('25000.00', $depense->montant);

        $part = PartAlimentation::sole();
        $this->assertSame($vache->id, $part->bovin_id);
        $this->assertSame('25000.00', $part->cout);
    }

    public function test_un_repas_de_groupe_se_repartit_entre_les_animaux_presents_au_centime_pres(): void
    {
        ['exploitation' => $exploitation, 'campagne' => $campagne, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();

        $presentes = collect([$this->vache($unite), $this->vache($unite), $this->vache($unite)]);
        Bovin::factory()->vendue()->create(['exploitation_id' => $exploitation->id, 'unite_production_id' => $unite->id]);
        $ailleurs = UniteProduction::factory()->etable()->create(['exploitation_id' => $exploitation->id]);
        $this->vache($ailleurs);
        $aliment = $this->aliment($unite, 100, 1000);

        $this->actingAs($gerant, 'sanctum')
            ->postJson('/api/v1/activites', [
                'campagne_id' => $campagne->id,
                'type' => 'alimentation',
                'date' => Carbon::today()->toDateString(),
                'intrant_id' => $aliment->id,
                'quantite' => 10,
            ])
            ->assertCreated()
            ->assertJsonPath('animaux_nourris', 3);

        $parts = PartAlimentation::orderBy('bovin_id')->get();

        $this->assertEqualsCanonicalizing($presentes->pluck('id')->all(), $parts->pluck('bovin_id')->all());
        $this->assertSame(['3333.34', '3333.33', '3333.33'], $parts->pluck('cout')->all());
        $this->assertSame(10000.0, round((float) $parts->sum('cout'), 2));
        $this->assertSame(10.0, round((float) $parts->sum('quantite'), 2));
    }

    public function test_un_stock_insuffisant_n_ecrit_rien(): void
    {
        ['campagne' => $campagne, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();
        $vache = $this->vache($unite);
        $aliment = $this->aliment($unite, 5, 2000);

        $this->actingAs($gerant, 'sanctum')
            ->postJson('/api/v1/activites', [
                'campagne_id' => $campagne->id,
                'bovin_id' => $vache->id,
                'type' => 'alimentation',
                'date' => Carbon::today()->toDateString(),
                'intrant_id' => $aliment->id,
                'quantite' => 8,
            ])
            ->assertStatus(409);

        $this->assertSame(0, Activite::count());
        $this->assertSame(0, Depense::count());
        $this->assertSame(0, PartAlimentation::count());
        $this->assertSame('5.00', $aliment->refresh()->quantite_disponible);
    }

    public function test_une_correction_puis_une_suppression_restituent_le_stock(): void
    {
        ['campagne' => $campagne, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();
        $vache = $this->vache($unite);
        $aliment = $this->aliment($unite, 100, 1000);

        $donnees = [
            'campagne_id' => $campagne->id,
            'bovin_id' => $vache->id,
            'type' => 'alimentation',
            'date' => Carbon::today()->toDateString(),
            'intrant_id' => $aliment->id,
            'quantite' => 10,
        ];
        $id = $this->actingAs($gerant, 'sanctum')
            ->postJson('/api/v1/activites', $donnees)
            ->assertCreated()
            ->json('id');

        $this->putJson("/api/v1/activites/{$id}", ['quantite' => 4] + $donnees)
            ->assertOk()
            ->assertJsonPath('data.cout', 4000);

        $this->assertSame('96.00', $aliment->refresh()->quantite_disponible);
        $this->assertSame('4000.00', Depense::sole()->montant);
        $this->assertSame('4000.00', PartAlimentation::sole()->cout);

        $this->deleteJson("/api/v1/activites/{$id}")->assertNoContent();

        $this->assertSame('100.00', $aliment->refresh()->quantite_disponible);
        $this->assertSame(0, Depense::count());
        $this->assertSame(0, PartAlimentation::count());
        $this->assertSame(4, $aliment->mouvements()->count(), 'Consommation, retour, consommation, retour.');
    }

    public function test_une_correction_sans_cout_ne_remet_pas_le_cout_a_zero(): void
    {
        ['exploitation' => $exploitation, 'campagne' => $campagne, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();
        $vache = $this->vache($unite);

        $donnees = [
            'campagne_id' => $campagne->id,
            'bovin_id' => $vache->id,
            'type' => 'alimentation',
            'date' => Carbon::today()->toDateString(),
            'description' => 'Foin achete au voisin',
        ];

        $id = $this->actingAs($gerant, 'sanctum')
            ->postJson('/api/v1/activites', ['cout' => 15000] + $donnees)
            ->assertCreated()
            ->json('id');
        $trayeur = $this->membre($exploitation, 'trayeur');
        Activite::whereKey($id)->update(['user_id' => $trayeur->id]);

        $this->actingAs($trayeur, 'sanctum')
            ->putJson("/api/v1/activites/{$id}", ['cout' => null, 'description' => 'Foin de brachiaria'] + $donnees)
            ->assertOk();

        $this->assertSame('15000.00', Activite::find($id)->cout);
        $this->assertSame('15000.00', Depense::sole()->montant);
    }

    public function test_une_distribution_changee_en_autre_operation_rend_le_stock_et_oublie_l_aliment(): void
    {
        ['campagne' => $campagne, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();
        $vache = $this->vache($unite);
        $aliment = $this->aliment($unite, 100, 1000);

        $id = $this->actingAs($gerant, 'sanctum')
            ->postJson('/api/v1/activites', [
                'campagne_id' => $campagne->id,
                'bovin_id' => $vache->id,
                'type' => 'alimentation',
                'date' => Carbon::today()->toDateString(),
                'intrant_id' => $aliment->id,
                'quantite' => 10,
            ])
            ->assertCreated()
            ->json('id');

        $this->putJson("/api/v1/activites/{$id}", [
            'campagne_id' => $campagne->id,
            'bovin_id' => $vache->id,
            'type' => 'vaccination',
            'date' => Carbon::today()->toDateString(),
        ])->assertOk();

        $activite = Activite::find($id);
        $this->assertNull($activite->intrant_id);
        $this->assertNull($activite->quantite);
        $this->assertSame('100.00', $aliment->refresh()->quantite_disponible);
        $this->assertSame(0, Depense::count());
        $this->assertSame(0, PartAlimentation::count());
    }

    public function test_un_medicament_ne_se_distribue_pas_comme_un_aliment(): void
    {
        ['exploitation' => $exploitation, 'campagne' => $campagne, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();
        $vache = $this->vache($unite);
        $medicament = Intrant::factory()->medicament()->create(['exploitation_id' => $exploitation->id]);

        $this->actingAs($gerant, 'sanctum')
            ->postJson('/api/v1/activites', [
                'campagne_id' => $campagne->id,
                'bovin_id' => $vache->id,
                'type' => 'alimentation',
                'date' => Carbon::today()->toDateString(),
                'intrant_id' => $medicament->id,
                'quantite' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('intrant_id');
    }

    public function test_le_cout_alimentaire_par_litre_departage_les_vaches(): void
    {
        ['exploitation' => $exploitation, 'campagne' => $campagne, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();
        $bonne = $this->vache($unite);
        $faible = $this->vache($unite);
        $aliment = $this->aliment($unite, 100, 1000);

        Auth::login($gerant);

        foreach ([[$bonne, 20.0], [$faible, 5.0]] as [$vache, $litres]) {
            app(ServiceProduction::class)->enregistrer($campagne, $vache, [
                'date' => Carbon::today()->toDateString(),
                'moment' => 'matin',
                'litres' => $litres,
            ]);
        }

        $this->actingAs($gerant, 'sanctum')
            ->postJson('/api/v1/activites', [
                'campagne_id' => $campagne->id,
                'type' => 'alimentation',
                'date' => Carbon::today()->toDateString(),
                'intrant_id' => $aliment->id,
                'quantite' => 20,
            ])
            ->assertCreated();

        $reponse = $this->getJson('/api/v1/finance/alimentation?campagne_id='.$campagne->id)->assertOk();

        $parVache = collect($reponse->json('animaux'))->keyBy('bovin.id');
        $this->assertSame(10000, $parVache[$bonne->id]['cout']);
        $this->assertSame(500, $parVache[$bonne->id]['cout_par_litre']);
        $this->assertSame(2000, $parVache[$faible->id]['cout_par_litre']);
        $this->assertSame(20000, $reponse->json('total.cout'));
        $this->assertSame(800, $reponse->json('total.cout_par_litre'));

        $this->getJson("/api/v1/bovins/{$faible->id}/dossier")
            ->assertOk()
            ->assertJsonPath('alimentation.cout', 10000)
            ->assertJsonPath('alimentation.aliments.0.quantite', 10);

        $trayeur = $this->membre($exploitation, 'trayeur');

        $this->actingAs($trayeur, 'sanctum')->getJson('/api/v1/finance/alimentation')->assertForbidden();
        $this->getJson("/api/v1/bovins/{$faible->id}/dossier")
            ->assertOk()
            ->assertJsonMissingPath('alimentation');
    }

    private function vache(UniteProduction $unite): Bovin
    {
        return Bovin::factory()->enLactationDepuis(60)->create([
            'exploitation_id' => $unite->exploitation_id,
            'unite_production_id' => $unite->id,
        ]);
    }

    private function aliment(UniteProduction $unite, float $stock, float $coutUnitaire): Intrant
    {
        return Intrant::factory()->create([
            'exploitation_id' => $unite->exploitation_id,
            'quantite_disponible' => $stock,
            'cout_unitaire_moyen' => $coutUnitaire,
            'seuil_alerte' => 0,
        ]);
    }
}
