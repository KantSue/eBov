<?php

namespace Tests\Feature;

use App\Jobs\AnalyserRentabiliteBovins;
use App\Models\Bovin;
use App\Models\Client;
use App\Models\Prediction;
use App\Models\Production;
use App\Models\Recette;
use App\Models\Traitement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Classement du troupeau par rentabilite.
 *
 * Le service Python n'est pas lance pendant les tests : ses appels sont
 * simules. Ce qui est verifie ici, c'est le travail de Laravel, et c'est
 * celui ou les erreurs se cachent : quels chiffres sont rassembles, quel
 * prix du litre est retenu, quelles vaches sont ecartees de l'analyse, et
 * ce qui est effectivement enregistre.
 */
class RentabiliteBovinsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function troupeauEnProduction(int $nombre = 3): array
    {
        $ferme = $this->exploitationComplete();

        $this->actingAs($ferme['gerant']);

        $vaches = collect(range(1, $nombre))->map(function (int $index) use ($ferme): Bovin {
            $vache = Bovin::factory()->enLactationDepuis(100)->create([
                'exploitation_id' => $ferme['exploitation']->id,
                'unite_production_id' => $ferme['unite']->id,
                'prix_acquisition' => 2_800_000,
            ]);

            foreach (range(0, 9) as $recul) {
                Production::factory()->create([
                    'exploitation_id' => $ferme['exploitation']->id,
                    'campagne_id' => $ferme['campagne']->id,
                    'bovin_id' => $vache->id,
                    'user_id' => $ferme['gerant']->id,
                    'date' => Carbon::today()->subDays($recul),
                    'moment' => 'matin',
                    'litres' => 16.0 - $index,
                ]);
            }

            return $vache;
        });

        // Une vente, pour que le prix moyen du litre existe.
        $client = Client::factory()->create(['exploitation_id' => $ferme['exploitation']->id]);

        Recette::factory()->create([
            'exploitation_id' => $ferme['exploitation']->id,
            'campagne_id' => $ferme['campagne']->id,
            'client_id' => $client->id,
            'user_id' => $ferme['gerant']->id,
            'type' => 'lait',
            'statut' => 'payee',
            'date' => Carbon::today()->subDays(3),
            'quantite' => 400.0,
            'prix_unitaire' => 1550.0,
            'montant' => 620_000.0,
        ]);

        return $ferme + ['vaches' => $vaches];
    }

    /** @var array<string, mixed> */
    private array $reponseDuService = [];

    /**
     * Intercepte l'appel au service et renvoie une reponse conforme.
     *
     * La reponse est rangee dans une propriete, et la fausse requete la
     * relit a chaque appel. Enregistrer un second Http::fake ne suffirait
     * pas : Laravel empile les interceptions et garde la premiere qui
     * correspond, si bien qu'un test en deux temps recevrait deux fois la
     * meme reponse.
     *
     * @param  list<array<string, mixed>>  $predictions
     */
    private function simulerLeService(array $predictions, string $version = 'rentabilite-1.0.0-kmeans'): void
    {
        config(['ebov.ml.actif' => true]);

        $this->reponseDuService = [
            'version_modele' => $version,
            'methode' => 'kmeans',
            'groupes' => 3,
            'predictions' => $predictions,
        ];

        Http::fake(['*/analyser/rentabilite' => fn () => Http::response($this->reponseDuService)]);
    }

    public function test_le_classement_est_enregistre_avec_son_motif(): void
    {
        $ferme = $this->troupeauEnProduction();
        $vache = $ferme['vaches']->first();

        $this->simulerLeService([[
            'bovin_id' => $vache->id,
            'marge_par_jour' => -1250.50,
            'score' => 1.0,
            'a_surveiller' => true,
            'segment' => 'a_surveiller',
            'rang' => 1,
            'sur' => 3,
            'efficacite' => 0.62,
            'motif' => 'Vache signalee : marge negative sur la periode.',
        ]]);

        AnalyserRentabiliteBovins::dispatchSync($ferme['exploitation']->id);

        $prediction = Prediction::withoutGlobalScopes()
            ->where('type', 'rentabilite')
            ->where('bovin_id', $vache->id)
            ->firstOrFail();

        $this->assertSame('-1250.50', $prediction->valeur_predite);
        $this->assertTrue($prediction->anomalie, 'Une vache a surveiller doit etre signalee.');
        $this->assertSame('a_surveiller', $prediction->detail['segment']);
        $this->assertStringContainsString('marge negative', $prediction->detail['motif']);
        $this->assertSame('rentabilite-1.0.0-kmeans', $prediction->version_modele);
    }

    /**
     * Le prix retenu est celui que la laiterie a reellement paye, lu dans
     * les ventes. Un prix de configuration serait perime des la premiere
     * renegociation, et toutes les marges avec lui.
     */
    public function test_le_prix_du_litre_est_lu_dans_les_ventes(): void
    {
        $ferme = $this->troupeauEnProduction();

        $this->simulerLeService([]);

        AnalyserRentabiliteBovins::dispatchSync($ferme['exploitation']->id);

        Http::assertSent(function ($requete): bool {
            return abs($requete->data()['prix_litre'] - 1550.0) < 0.01;
        });
    }

    /**
     * Sans vente de lait, aucune marge n'est calculable : le job doit
     * s'arreter plutot que de publier un classement fonde sur un prix nul.
     */
    public function test_sans_vente_de_lait_aucun_classement_n_est_publie(): void
    {
        $ferme = $this->exploitationComplete();

        Bovin::factory()->enLactationDepuis(100)->create([
            'exploitation_id' => $ferme['exploitation']->id,
            'unite_production_id' => $ferme['unite']->id,
        ]);

        $this->simulerLeService([['bovin_id' => 1, 'marge_par_jour' => 10, 'score' => 1]]);

        AnalyserRentabiliteBovins::dispatchSync($ferme['exploitation']->id);

        Http::assertNothingSent();
        $this->assertDatabaseCount('predictions', 0);
    }

    /**
     * Une vache qui vient de veler n'a pas encore de traites : la juger
     * produirait une fausse alerte sur un animal parfaitement sain.
     */
    public function test_une_vache_sans_traite_sur_la_periode_est_ecartee_de_l_analyse(): void
    {
        $ferme = $this->troupeauEnProduction(2);

        $fraiche = Bovin::factory()->enLactationDepuis(3)->create([
            'exploitation_id' => $ferme['exploitation']->id,
            'unite_production_id' => $ferme['unite']->id,
        ]);

        $this->simulerLeService([]);

        AnalyserRentabiliteBovins::dispatchSync($ferme['exploitation']->id);

        Http::assertSent(function ($requete) use ($fraiche): bool {
            $soumises = array_column($requete->data()['vaches'], 'bovin_id');

            return ! in_array($fraiche->id, $soumises, true) && count($soumises) === 2;
        });
    }

    /**
     * Le cout des soins doit suivre l'animal : c'est souvent lui qui fait
     * basculer une vache du cote non rentable.
     */
    public function test_le_cout_des_soins_est_impute_a_la_bonne_vache(): void
    {
        $ferme = $this->troupeauEnProduction(2);
        $soignee = $ferme['vaches']->first();

        Traitement::factory()->create([
            'exploitation_id' => $ferme['exploitation']->id,
            'bovin_id' => $soignee->id,
            'campagne_id' => $ferme['campagne']->id,
            'user_id' => $ferme['gerant']->id,
            'intrant_id' => null,
            'date' => Carbon::today()->subDays(5),
            'cout' => 450_000,
        ]);

        $this->simulerLeService([]);

        AnalyserRentabiliteBovins::dispatchSync($ferme['exploitation']->id);

        Http::assertSent(function ($requete) use ($soignee): bool {
            $parBovin = collect($requete->data()['vaches'])->keyBy('bovin_id');

            return abs($parBovin[$soignee->id]['cout_soins'] - 450_000.0) < 1.0
                && $parBovin->except($soignee->id)->every(fn ($v): bool => $v['cout_soins'] == 0.0);
        });
    }

    /**
     * L'amortissement du prix d'achat doit peser sur la periode, sinon une
     * bete payee trois millions parait aussi rentable qu'une bete nee sur
     * l'exploitation.
     */
    public function test_le_prix_d_acquisition_est_amorti_sur_la_periode(): void
    {
        $ferme = $this->troupeauEnProduction(1);

        $this->simulerLeService([]);

        AnalyserRentabiliteBovins::dispatchSync($ferme['exploitation']->id);

        Http::assertSent(function ($requete): bool {
            $amortissement = $requete->data()['vaches'][0]['amortissement'];

            // 2 800 000 Ar sur sept ans, rapportes a quatre-vingt-dix jours.
            $attendu = 2_800_000 / (7 * 365) * 90;

            return abs($amortissement - $attendu) < 1.0;
        });
    }

    public function test_le_job_ne_fait_rien_si_le_service_est_eteint(): void
    {
        $ferme = $this->troupeauEnProduction();

        config(['ebov.ml.actif' => false]);
        Http::fake();

        AnalyserRentabiliteBovins::dispatchSync($ferme['exploitation']->id);

        Http::assertNothingSent();
        $this->assertDatabaseCount('predictions', 0);
    }

    /**
     * Rejouer le job doit remplacer le classement du jour, pas en empiler
     * un second : sinon l'interface afficherait deux fois chaque vache.
     */
    public function test_rejouer_le_job_remplace_le_classement_du_jour(): void
    {
        $ferme = $this->troupeauEnProduction();
        $vache = $ferme['vaches']->first();

        $ligne = [
            'bovin_id' => $vache->id,
            'marge_par_jour' => 500.0,
            'score' => 0.8,
            'a_surveiller' => false,
            'segment' => 'moyenne',
            'motif' => 'Rentabilite dans la moyenne du troupeau.',
        ];

        $this->simulerLeService([$ligne]);
        AnalyserRentabiliteBovins::dispatchSync($ferme['exploitation']->id);

        $this->simulerLeService([[...$ligne, 'marge_par_jour' => -200.0, 'a_surveiller' => true]]);
        AnalyserRentabiliteBovins::dispatchSync($ferme['exploitation']->id);

        $this->assertDatabaseCount('predictions', 1);

        $prediction = Prediction::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('-200.00', $prediction->valeur_predite);
        $this->assertTrue($prediction->anomalie);
    }

    public function test_l_api_renvoie_le_classement_trie_par_urgence(): void
    {
        $ferme = $this->exploitationComplete();

        $vaches = Bovin::factory()->count(3)->create([
            'exploitation_id' => $ferme['exploitation']->id,
            'unite_production_id' => $ferme['unite']->id,
        ]);

        foreach ([0.2, 1.0, 0.6] as $index => $score) {
            Prediction::withoutGlobalScopes()->create([
                'exploitation_id' => $ferme['exploitation']->id,
                'type' => 'rentabilite',
                'bovin_id' => $vaches[$index]->id,
                'date_prevue' => Carbon::today(),
                'valeur_predite' => 1000 * (1 - $score),
                'score' => $score,
                'anomalie' => $score > 0.8,
                'version_modele' => 'rentabilite-1.0.0-kmeans',
                'detail' => ['segment' => 'moyenne', 'motif' => 'Test.'],
            ]);
        }

        $reponse = $this->actingAs($ferme['gerant'], 'sanctum')
            ->getJson('/api/v1/previsions?type=rentabilite')
            ->assertOk();

        $scores = array_column($reponse->json('data'), 'score');

        $this->assertSame(
            [1.0, 0.6, 0.2],
            array_map('floatval', $scores),
            'La vache la moins rentable doit arriver en tete.',
        );
        $this->assertSame('Test.', $reponse->json('data.0.detail.motif'));
    }
}
