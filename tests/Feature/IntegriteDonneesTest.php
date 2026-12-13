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

/**
 * Integrite des enregistrements : la triche doit se voir.
 *
 * Ces tests ne verifient pas que l'application fonctionne, mais qu'elle
 * detecte une falsification faite dans son dos, directement en base. C'est
 * le seul moyen d'eprouver le chainage : si le test passait par l'API, il
 * ne testerait que les policies.
 */
class IntegriteDonneesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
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

    /**
     * Le cas d'ecole : douze litres passes a vingt directement en base.
     * L'empreinte de la ligne ne correspond plus a son contenu.
     */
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
        // La ligne a ete reecrite, pas retiree : le chainage tient encore.
        $this->assertSame([], $rapport['maillons_rompus']);
    }

    /**
     * Une ligne supprimee ne laisse pas d'empreinte incoherente : c'est le
     * maillon qui se rompt, puisque la suivante pointe vers une empreinte
     * qui n'existe plus. Les deux defauts doivent rester distincts, parce
     * qu'ils ne racontent pas la meme histoire.
     */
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

    /**
     * L'annulation d'une traite ne doit pas casser la chaine : elle ne
     * touche qu'au motif d'ecart, qui est hors empreinte. C'est ce qui
     * permet de corriger une erreur sans detruire la preuve.
     */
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
        // Les litres n'ont pas bouge : c'est la ligne scellee qui reste.
        $this->assertSame('12.00', $relue->litres);
    }

    /**
     * La racine de Merkle resume la journee en une empreinte unique, signee.
     * Retirer une traite apres coup doit faire echouer la recomposition.
     */
    public function test_la_racine_de_merkle_detecte_une_traite_disparue(): void
    {
        $ferme = $this->journeeDeTraite();

        $hier = Carbon::today()->subDay()->toDateString();

        // Les traites du jour sont scellees sous la date d'hier pour que la
        // journee soit scellable : on ne scelle pas une journee en cours.
        DB::table('productions')->update(['date' => $hier]);

        $racine = app(ServiceMerkle::class)->scellerJournee($ferme['exploitation']->id, $hier);

        $this->assertSame(4, $racine->nombre_feuilles);

        $avant = app(ServiceMerkle::class)->verifierJournee($ferme['exploitation']->id, $hier);
        $this->assertTrue($avant['racine_valide']);
        $this->assertTrue($avant['signature_valide']);

        DB::table('productions')->orderBy('id')->limit(1)->delete();

        $apres = app(ServiceMerkle::class)->verifierJournee($ferme['exploitation']->id, $hier);

        $this->assertFalse($apres['racine_valide'], 'La racine doit changer si une feuille disparait.');
        // La signature, elle, reste valable : c'est la racine enregistree
        // qui est signee, et c'est bien la comparaison avec les donnees
        // actuelles qui revele la suppression.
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
