<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Bovin;
use App\Models\Campagne;
use App\Models\Client;
use App\Models\Intrant;
use App\Models\Recette;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Parcours de l'API, du point de vue du client Angular.
 *
 * On verifie ici ce que l'interface rencontre vraiment : le refus sans
 * jeton, la forme des reponses, les codes de retour. Les tests de policy
 * disent qui a le droit ; ceux-ci disent que la route repond comme promis.
 */
class ApiParcoursTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_routes_protegees_refusent_sans_jeton(): void
    {
        $this->getJson('/api/v1/tableau-bord')->assertUnauthorized();
        $this->getJson('/api/v1/bovins')->assertUnauthorized();
        $this->getJson('/api/v1/journal-audit')->assertUnauthorized();
    }

    public function test_une_inscription_cree_l_exploitation_son_trousseau_et_son_gerant(): void
    {
        $reponse = $this->postJson('/api/v1/inscription', [
            'exploitation_nom' => 'Ferme Analamanga',
            'exploitation_adresse' => 'Lot 12, Ambohidratrimo',
            'exploitation_nif' => '1234567890',
            'exploitation_telephone' => '+261 34 12 345 67',
            'nom' => 'Rakoto Jean',
            'email' => 'rakoto@analamanga.mg',
            'telephone' => '+261 34 12 345 68',
            'password' => 'motdepasse-solide',
            'password_confirmation' => 'motdepasse-solide',
        ]);

        $reponse->assertCreated()->assertJsonStructure(['token', 'utilisateur' => ['id', 'nom', 'role']]);

        $this->assertDatabaseHas('exploitations', ['nom' => 'Ferme Analamanga']);
        $this->assertDatabaseHas('users', ['email' => 'rakoto@analamanga.mg', 'role' => 'gerant']);
        $this->assertDatabaseCount('cles_exploitation', 1);

        // Le NIF ne doit pas se retrouver en clair dans la table.
        $this->assertDatabaseMissing('exploitations', ['nif' => '1234567890']);
    }

    public function test_la_connexion_delivre_un_jeton_utilisable(): void
    {
        ['gerant' => $gerant] = $this->exploitationComplete();

        $reponse = $this->postJson('/api/v1/connexion', [
            'email' => $gerant->email,
            'password' => 'password',
        ]);

        $jeton = $reponse->assertOk()->json('token');

        $this->assertNotEmpty($jeton);

        $this->withHeader('Authorization', 'Bearer '.$jeton)
            ->getJson('/api/v1/moi')
            ->assertOk()
            ->assertJsonPath('data.email', $gerant->email);
    }

    public function test_de_mauvais_identifiants_sont_refuses(): void
    {
        ['gerant' => $gerant] = $this->exploitationComplete();

        $this->postJson('/api/v1/connexion', [
            'email' => $gerant->email,
            'password' => 'mauvais-mot-de-passe',
        ])->assertStatus(422);
    }

    public function test_le_tableau_de_bord_repond_avec_ses_indicateurs(): void
    {
        ['gerant' => $gerant] = $this->exploitationComplete();

        $this->actingAs($gerant, 'sanctum')
            ->getJson('/api/v1/tableau-bord')
            ->assertOk()
            ->assertJsonStructure(['donnees', 'service_prevision']);
    }

    public function test_la_creation_d_un_bovin_puis_sa_relecture(): void
    {
        ['exploitation' => $exploitation, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();

        $reponse = $this->actingAs($gerant, 'sanctum')->postJson('/api/v1/bovins', [
            'unite_production_id' => $unite->id,
            'numero_boucle' => 'MG000123',
            'nom' => 'Vola',
            'race' => 'Holstein',
            'sexe' => 'F',
            'date_naissance' => Carbon::today()->subYears(4)->toDateString(),
            'statut' => 'en_lactation',
            'rang_lactation' => 2,
            'date_dernier_velage' => Carbon::today()->subDays(60)->toDateString(),
        ]);

        $id = $reponse->assertCreated()->json('data.id');

        $this->actingAs($gerant, 'sanctum')
            ->getJson('/api/v1/bovins/'.$id)
            ->assertOk()
            ->assertJsonPath('data.numero_boucle', 'MG000123');

        $this->actingAs($gerant, 'sanctum')
            ->getJson('/api/v1/bovins/'.$id.'/dossier')
            ->assertOk()
            ->assertJsonStructure([
                'bovin',
                'sous_delai_attente',
                'productions_recentes',
                'traitements',
                'descendants',
            ]);

        $this->assertDatabaseHas('bovins', [
            'exploitation_id' => $exploitation->id,
            'numero_boucle' => 'MG000123',
        ]);
    }

    /**
     * Une sortie de stock superieure au disponible doit etre refusee avec
     * un code explicite, pas provoquer une erreur 500 ni un stock negatif.
     */
    public function test_une_sortie_de_stock_impossible_renvoie_409(): void
    {
        ['exploitation' => $exploitation, 'gerant' => $gerant] = $this->exploitationComplete();

        $intrant = Intrant::factory()->create([
            'exploitation_id' => $exploitation->id,
            'quantite_disponible' => 10,
        ]);

        $this->actingAs($gerant, 'sanctum')
            ->postJson('/api/v1/intrants/'.$intrant->id.'/mouvement', [
                'type' => 'sortie',
                'quantite' => 50,
                'date' => Carbon::today()->toDateString(),
                'motif' => 'Vente',
            ])
            ->assertStatus(409);

        $this->assertSame(10.0, (float) $intrant->fresh()->quantite_disponible);
    }

    /**
     * Le bon de livraison est verifiable sans compte : c'est la laiterie
     * qui scanne le QR code, et elle n'en a pas.
     */
    public function test_un_bon_emis_est_verifiable_publiquement(): void
    {
        ['exploitation' => $exploitation, 'campagne' => $campagne, 'gerant' => $gerant] = $this->exploitationComplete();

        $client = Client::factory()->create(['exploitation_id' => $exploitation->id]);

        $recette = Recette::factory()->create([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'client_id' => $client->id,
            'user_id' => $gerant->id,
        ]);

        $jeton = $this->actingAs($gerant, 'sanctum')
            ->postJson('/api/v1/recettes/'.$recette->id.'/emettre')
            ->assertOk()
            ->json('data.qr_code');

        $this->assertNotEmpty($jeton);

        // Sans aucune authentification, cette fois.
        $this->getJson('/api/v1/verifier/'.$jeton)
            ->assertOk()
            ->assertJsonPath('controles.signature', true)
            ->assertJsonPath('controles.chainage', true);
    }

    public function test_un_jeton_inconnu_ne_revele_rien(): void
    {
        $this->getJson('/api/v1/verifier/jeton-qui-n-existe-pas')->assertNotFound();
    }

    public function test_la_liste_des_activites_est_paginee_et_filtrable(): void
    {
        ['exploitation' => $exploitation, 'campagne' => $campagne, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();

        $vache = Bovin::factory()->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $unite->id,
        ]);

        Activite::factory()->count(3)->vaccination()->create([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'bovin_id' => $vache->id,
            'user_id' => $gerant->id,
        ]);

        Activite::factory()->count(2)->create([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'user_id' => $gerant->id,
            'type' => 'nettoyage',
        ]);

        $this->actingAs($gerant, 'sanctum')
            ->getJson('/api/v1/activites?type=vaccination&par_page=10')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_une_campagne_cloturee_est_marquee_comme_telle(): void
    {
        ['exploitation' => $exploitation, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();

        $campagne = Campagne::factory()->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $unite->id,
        ]);

        $this->actingAs($gerant, 'sanctum')
            ->postJson('/api/v1/campagnes/'.$campagne->id.'/cloturer')
            ->assertOk()
            ->assertJsonPath('data.statut', 'cloturee');

        $this->assertNotNull($campagne->fresh()->date_fin_reelle);
    }
}
