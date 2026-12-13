<?php

namespace Tests\Feature;

use App\Models\Bovin;
use App\Models\Client;
use App\Models\JournalAudit;
use App\Models\Production;
use App\Models\Recette;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Autorisations : ce que chaque role a le droit de faire.
 *
 * Masquer un bouton dans l'interface Angular ne protege rien, puisque
 * l'API reste joignable directement. Ces tests verifient donc les refus
 * cote serveur, role par role, et surtout les interdits absolus : une
 * traite ne se modifie pas, un journal d'audit ne s'ecrit pas.
 */
class AutorisationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_trayeur_ne_peut_pas_toucher_aux_recettes(): void
    {
        ['exploitation' => $exploitation] = $this->exploitationComplete();

        $trayeur = $this->membre($exploitation, 'trayeur');
        $comptable = $this->membre($exploitation, 'comptable');

        $client = Client::factory()->create(['exploitation_id' => $exploitation->id]);
        $recette = Recette::factory()->create([
            'exploitation_id' => $exploitation->id,
            'client_id' => $client->id,
            'user_id' => $comptable->id,
            'campagne_id' => null,
        ]);

        $this->assertFalse($trayeur->can('view', $recette));
        $this->assertFalse($trayeur->can('update', $recette));
        $this->assertFalse($trayeur->can('emettre', $recette));

        $this->assertTrue($comptable->can('view', $recette));
        $this->assertTrue($comptable->can('emettre', $recette));
    }

    /**
     * Une traite est un enregistrement scelle. Autoriser sa modification
     * detruirait la chaine d'empreintes, et donc la preuve. Une erreur se
     * corrige par une annulation tracee, jamais par une reecriture.
     */
    public function test_une_traite_ne_se_modifie_ni_ne_se_supprime(): void
    {
        ['exploitation' => $exploitation, 'campagne' => $campagne, 'unite' => $unite, 'gerant' => $gerant] = $this->exploitationComplete();

        $vache = Bovin::factory()->enLactationDepuis(50)->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $unite->id,
        ]);

        $production = Production::factory()->create([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'bovin_id' => $vache->id,
            'user_id' => $gerant->id,
        ]);

        $this->assertFalse($gerant->can('update', $production));
        $this->assertFalse($gerant->can('delete', $production));
        $this->assertTrue($gerant->can('annuler', $production));
    }

    /**
     * Un journal que son lecteur peut retoucher ne prouve rien : meme le
     * super-admin n'y ecrit pas.
     */
    public function test_le_journal_d_audit_n_est_jamais_modifiable(): void
    {
        ['gerant' => $gerant] = $this->exploitationComplete();
        $superAdmin = User::factory()->superAdmin()->create();

        foreach ([$gerant, $superAdmin] as $utilisateur) {
            $this->assertFalse($utilisateur->can('create', JournalAudit::class));
            $this->assertFalse($utilisateur->can('update', new JournalAudit));
            $this->assertFalse($utilisateur->can('delete', new JournalAudit));
        }

        $this->assertTrue($gerant->can('viewAny', JournalAudit::class));
    }

    public function test_un_responsable_elevage_ne_lit_pas_le_journal_d_audit(): void
    {
        ['exploitation' => $exploitation] = $this->exploitationComplete();

        $responsable = $this->membre($exploitation, 'responsable_elevage');

        $this->assertFalse($responsable->can('viewAny', JournalAudit::class));
    }

    /**
     * Un compte desactive ne doit plus rien pouvoir faire, quel que soit
     * son role : c'est le before() du socle des policies qui s'en charge.
     */
    public function test_un_compte_desactive_perd_tous_ses_droits(): void
    {
        ['exploitation' => $exploitation] = $this->exploitationComplete();

        $gerantInactif = User::factory()->gerant()->inactif()->create([
            'exploitation_id' => $exploitation->id,
        ]);

        $client = Client::factory()->create(['exploitation_id' => $exploitation->id]);

        $this->assertFalse($gerantInactif->can('view', $client));
        $this->assertFalse($gerantInactif->can('create', Client::class));
    }

    /**
     * Personne ne change son propre role ni ne desactive son propre compte :
     * le premier viderait le controle d'acces de son sens, le second
     * pourrait laisser une exploitation sans gerant.
     */
    public function test_un_gerant_ne_se_modifie_pas_lui_meme(): void
    {
        ['exploitation' => $exploitation, 'gerant' => $gerant] = $this->exploitationComplete();

        $autre = $this->membre($exploitation, 'trayeur');

        $this->assertFalse($gerant->can('changerRole', $gerant));
        $this->assertFalse($gerant->can('desactiver', $gerant));

        $this->assertTrue($gerant->can('changerRole', $autre));
        $this->assertTrue($gerant->can('desactiver', $autre));
    }
}
