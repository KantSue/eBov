<?php

namespace Tests\Feature;

use App\Models\Bovin;
use App\Models\Production;
use App\Services\ServiceIntegrite;
use App\Services\ServiceMerkle;
use App\Services\ServiceProduction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntegriteDonneesTest extends TestCase
{
    use RefreshDatabase;

    private function journeeDeTraite(int $nombreDeTraites = 4): array
    {
        $ferme = $this->exploitationComplete();

        Auth::login($ferme['gerant']);

        for ($i = 0; $i < $nombreDeTraites; $i++) {
            $vache = Bovin::factory()->enLactationDepuis(60 + $i)->create([
                'exploitation_id' => $ferme['exploitation']->id,
                'unite_production_id' => $ferme['unite']->id,
            ]);

            app(ServiceProduction::class)->enregistrer($ferme['campagne'], $vache, [
                'date' => Carbon::today()->toDateString(),
                'moment' => 'matin',
                'litres' => 12.0,
            ]);
        }

        return $ferme;
    }

    public function test_une_chaine_intacte_est_reconnue_comme_telle(): void
    {
        $ferme = $this->journeeDeTraite();

        $rapport = app(ServiceIntegrite::class)->verifierChaine(
            Production::class,
            $ferme['exploitation']->id,
        );

        $this->assertSame(4, $rapport['total']);
        $this->assertTrue($rapport['intacte']);
        $this->assertSame([], $rapport['lignes_modifiees']);
        $this->assertSame([], $rapport['maillons_rompus']);
    }

    public function test_douze_litres_changes_en_vingt_sont_detectes(): void
    {
        $ferme = $this->journeeDeTraite();

        $cible = Production::withoutGlobalScopes()->orderBy('id')->skip(1)->first();

        DB::table('productions')->where('id', $cible->id)->update(['litres' => 20.0]);

        $rapport = app(ServiceIntegrite::class)->verifierChaine(
            Production::class,
            $ferme['exploitation']->id,
        );

        $this->assertFalse($rapport['intacte']);
        $this->assertContains($cible->id, $rapport['lignes_modifiees']);

        $this->assertSame([], $rapport['maillons_rompus']);
    }

    public function test_une_ligne_supprimee_rompt_le_maillon(): void
    {
        $ferme = $this->journeeDeTraite();

        $lignes = Production::withoutGlobalScopes()->orderBy('id')->get();
        $supprimee = $lignes[1];
        $suivante = $lignes[2];
        DB::table('productions')->where('id', $supprimee->id)->delete();

        $rapport = app(ServiceIntegrite::class)->verifierChaine(
            Production::class,
            $ferme['exploitation']->id,
        );
        $this->assertFalse($rapport['intacte']);
        $this->assertContains($suivante->id, $rapport['maillons_rompus']);
        $this->assertSame([], $rapport['lignes_modifiees']);
    }

    public function test_l_annulation_d_une_traite_preserve_la_chaine(): void
    {
        $ferme = $this->journeeDeTraite();

        $production = Production::withoutGlobalScopes()->orderBy('id')->first();

        app(ServiceProduction::class)->annuler($production, 'Erreur de saisie du trayeur');

        $rapport = app(ServiceIntegrite::class)->verifierChaine(
            Production::class,
            $ferme['exploitation']->id,
        );

        $this->assertTrue($rapport['intacte'], 'Une annulation tracee ne doit pas invalider la chaine.');

        $relue = $production->fresh();
        $this->assertTrue($relue->estAnnulee());
        $this->assertStringStartsWith('Annulee :', $relue->motif_ecart);
        $this->assertSame('12.00', $relue->litres);
    }

    public function test_la_racine_de_merkle_detecte_une_traite_disparue(): void
    {
        $ferme = $this->journeeDeTraite();

        $hier = Carbon::today()->subDay()->toDateString();

        DB::table('productions')->update(['date' => $hier]);

        $racine = app(ServiceMerkle::class)->scellerJournee($ferme['exploitation']->id, $hier);

        $this->assertSame(4, $racine->nombre_feuilles);

        $avant = app(ServiceMerkle::class)->verifierJournee($ferme['exploitation']->id, $hier);
        $this->assertTrue($avant['racine_valide']);
        $this->assertTrue($avant['signature_valide']);

        DB::table('productions')->orderBy('id')->limit(1)->delete();

        $apres = app(ServiceMerkle::class)->verifierJournee($ferme['exploitation']->id, $hier);
        $this->assertFalse($apres['racine_valide'], 'La racine doit changer si une feuille disparait.');

        $this->assertTrue($apres['signature_valide']);
        $this->assertSame(3, $apres['feuilles_trouvees']);
    }

    public function test_le_rapport_global_couvre_les_quatre_chaines(): void
    {
        $ferme = $this->journeeDeTraite(2);

        $rapport = app(ServiceIntegrite::class)->verifierToutesLesChaines($ferme['exploitation']->id);

        $this->assertSame(
            ['productions', 'traitements', 'recettes', 'journal_audit'],
            array_keys($rapport),
        );
        $this->assertTrue(app(ServiceIntegrite::class)->toutEstIntact($rapport));
    }
}
