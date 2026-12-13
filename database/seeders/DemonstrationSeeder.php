<?php

namespace Database\Seeders;

use App\Models\Bovin;
use App\Models\Campagne;
use App\Models\Client;
use App\Models\Depense;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\Production;
use App\Models\UniteProduction;
use App\Models\User;
use App\Services\ServiceInscription;
use App\Services\ServiceMerkle;
use App\Services\ServiceProduction;
use App\Services\ServiceRecette;
use App\Services\ServiceStock;
use App\Services\ServiceTraitement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Jeu de demonstration : deux exploitations laitieres malgaches.
 *
 * Deux et non une, et c'est volontaire : l'isolation entre locataires est
 * la regle la plus importante de l'application, et on ne peut pas la
 * montrer avec un seul jeu de donnees. La seconde exploitation sert de
 * temoin, a l'ecran comme dans les tests.
 *
 * Tout passe par les services metier, pas par des insertions directes :
 * les chaines d'empreintes, les mouvements de stock et les signatures sont
 * donc celles que l'application produirait vraiment. Un jeu de
 * demonstration fabrique a cote des services ne prouverait rien.
 */
class DemonstrationSeeder extends Seeder
{
    /** Mot de passe commun a tous les comptes de demonstration. */
    private const MOT_DE_PASSE = 'motdepasse';

    /** Nombre de jours de traite simules. */
    private const JOURS_SIMULES = 45;

    public function __construct(
        private readonly ServiceInscription $inscription,
        private readonly ServiceProduction $productions,
        private readonly ServiceTraitement $traitements,
        private readonly ServiceStock $stock,
        private readonly ServiceRecette $recettes,
        private readonly ServiceMerkle $merkle,
    ) {}

    public function run(): void
    {
        User::factory()->superAdmin()->create([
            'nom' => 'Administrateur plateforme',
            'email' => 'admin@ebov.mg',
            'password' => Hash::make(self::MOT_DE_PASSE),
        ]);

        $this->exploitation(
            'Ferme Ambatolampy',
            'Lot II A 14, Ambatolampy',
            'gerant@ambatolampy.mg',
            18,
        );

        $this->exploitation(
            'Ferme Antsirabe',
            'Route d\'Antsirabe, Vinaninkarena',
            'gerant@antsirabe.mg',
            9,
        );

        Auth::logout();

        $this->command?->info('Comptes de demonstration crees, mot de passe : '.self::MOT_DE_PASSE);
    }

    /**
     * Monte une exploitation complete et se connecte en tant que son gerant
     * le temps de la remplir : les services tracent l'auteur de chaque
     * ecriture par Auth::id(), il doit donc y avoir un utilisateur courant.
     */
    private function exploitation(string $nom, string $adresse, string $email, int $nombreVaches): void
    {
        $gerant = $this->inscription->inscrire([
            'exploitation_nom' => $nom,
            'exploitation_adresse' => $adresse,
            'exploitation_nif' => (string) fake()->numerify('##########'),
            'exploitation_telephone' => '+261 '.fake()->numerify('## ## ### ##'),
            'nom' => 'Gerant '.explode(' ', $nom)[1],
            'email' => $email,
            'password' => self::MOT_DE_PASSE,
            'telephone' => '+261 '.fake()->numerify('## ## ### ##'),
        ]);

        Auth::login($gerant);

        $exploitation = $gerant->exploitation;
        $equipe = $this->equipe($exploitation, $email);

        [$etable, $salleDeTraite] = $this->unites($exploitation);
        $campagne = $this->campagne($exploitation, $etable);
        $intrants = $this->intrants($exploitation);
        $vaches = $this->troupeau($exploitation, $etable, $nombreVaches);

        $this->soins($campagne, $vaches, $intrants['medicament'], $equipe['veterinaire']);
        $this->traites($campagne, $vaches, $equipe['trayeur']);
        $this->rations($campagne, $intrants['aliment']);
        $this->charges($campagne, $equipe['comptable']);
        $this->ventes($exploitation, $campagne, $equipe['comptable']);
        $this->sceller($exploitation);

        // Le premier bilan est calcule a la relecture : on verifie juste
        // que la salle de traite est bien rattachee a l'exploitation.
        $salleDeTraite->refresh();
    }

    /**
     * @return array<string, User>
     */
    private function equipe(Exploitation $exploitation, string $emailGerant): array
    {
        $domaine = explode('@', $emailGerant)[1];

        $roles = [
            'responsable' => 'responsable_elevage',
            'trayeur' => 'trayeur',
            'veterinaire' => 'veterinaire',
            'comptable' => 'comptable',
        ];

        $equipe = [];

        foreach ($roles as $cle => $role) {
            $equipe[$cle] = User::factory()->create([
                'exploitation_id' => $exploitation->id,
                'nom' => ucfirst(str_replace('_', ' ', $role)),
                'email' => $cle.'@'.$domaine,
                'password' => Hash::make(self::MOT_DE_PASSE),
                'role' => $role,
            ]);
        }

        return $equipe;
    }

    /**
     * @return array{0: UniteProduction, 1: UniteProduction}
     */
    private function unites(Exploitation $exploitation): array
    {
        $etable = UniteProduction::factory()->etable()->create([
            'exploitation_id' => $exploitation->id,
            'code' => 'ETB-01',
            'nom' => 'Etable principale',
            'localisation' => $exploitation->adresse,
        ]);

        $salle = UniteProduction::factory()->salleDeTraite()->create([
            'exploitation_id' => $exploitation->id,
            'code' => 'TRA-01',
            'nom' => 'Salle de traite',
        ]);

        UniteProduction::factory()->create([
            'exploitation_id' => $exploitation->id,
            'code' => 'PAT-01',
            'nom' => 'Paturage nord',
            'type' => 'paturage',
            'capacite' => null,
            'superficie_ha' => 12.5,
        ]);

        return [$etable, $salle];
    }

    private function campagne(Exploitation $exploitation, UniteProduction $etable): Campagne
    {
        $debut = Carbon::today()->subDays(self::JOURS_SIMULES + 15);

        return Campagne::factory()->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $etable->id,
            'nom' => 'Campagne laitiere '.$debut->year,
            'type_production' => 'lait',
            'date_debut' => $debut,
            'date_fin_prevue' => $debut->copy()->addMonths(10),
            'statut' => 'en_cours',
            'objectif_litres' => 45000,
        ]);
    }

    /**
     * @return array{aliment: Intrant, medicament: Intrant}
     */
    private function intrants(Exploitation $exploitation): array
    {
        $aliment = Intrant::factory()->create([
            'exploitation_id' => $exploitation->id,
            'nom' => 'Provende laitiere',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'quantite_disponible' => 0,
            'seuil_alerte' => 300,
            'cout_unitaire_moyen' => 0,
            'delai_attente_lait_jours' => 0,
        ]);

        // Le stock de depart passe par le service : la quantite et le cout
        // moyen sont donc calcules comme en production.
        $this->stock->entrer($aliment, 2500, [
            'cout_unitaire' => 2100,
            'date' => Carbon::today()->subDays(self::JOURS_SIMULES)->toDateString(),
            'motif' => 'Stock de depart',
        ]);

        $medicament = Intrant::factory()->medicament(4)->create([
            'exploitation_id' => $exploitation->id,
            'nom' => 'Oxytetracycline LA',
            'quantite_disponible' => 0,
            'seuil_alerte' => 8,
            'cout_unitaire_moyen' => 0,
        ]);

        $this->stock->entrer($medicament, 30, [
            'cout_unitaire' => 14500,
            'date' => Carbon::today()->subDays(self::JOURS_SIMULES)->toDateString(),
            'motif' => 'Achat pharmacie',
        ]);

        Intrant::factory()->vaccin()->create([
            'exploitation_id' => $exploitation->id,
            'nom' => 'Vaccin charbon symptomatique',
            'quantite_disponible' => 25,
            'seuil_alerte' => 5,
            'cout_unitaire_moyen' => 6500,
        ]);

        return ['aliment' => $aliment, 'medicament' => $medicament];
    }

    /**
     * Troupeau etale sur la lactation : chaque vache a un nombre de jours
     * depuis velage different, ce qui donne une courbe de production
     * realiste au niveau du troupeau et de quoi nourrir le modele de
     * prevision.
     *
     * @return Collection<int, Bovin>
     */
    private function troupeau(Exploitation $exploitation, UniteProduction $etable, int $nombre): Collection
    {
        $vaches = collect();

        for ($i = 1; $i <= $nombre; $i++) {
            $vaches->push(
                Bovin::factory()
                    ->enLactationDepuis(15 + ($i * 17) % 280)
                    ->create([
                        'exploitation_id' => $exploitation->id,
                        'unite_production_id' => $etable->id,
                        'numero_boucle' => sprintf('MG%s-%03d', substr((string) $exploitation->id, -2), $i),
                    ])
            );
        }

        // Quelques animaux non productifs, pour que les effectifs du
        // tableau de bord ne soient pas tous en lactation.
        Bovin::factory()->count(2)->tarie()->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $etable->id,
        ]);

        Bovin::factory()->count(3)->genisse()->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $etable->id,
        ]);

        Bovin::factory()->male()->create([
            'exploitation_id' => $exploitation->id,
            'unite_production_id' => $etable->id,
        ]);

        return $vaches;
    }

    /**
     * Deux soins : un dont le delai d'attente est termine, un qui court
     * encore. Le second fait ecarter automatiquement le lait des traites
     * du jour, ce qui rend la regle visible dans la demonstration.
     *
     * @param  Collection<int, Bovin>  $vaches
     */
    private function soins(Campagne $campagne, Collection $vaches, Intrant $medicament, User $veterinaire): void
    {
        Auth::login($veterinaire);

        $this->traitements->enregistrer($vaches->first(), [
            'campagne_id' => $campagne->id,
            'intrant_id' => $medicament->id,
            'date' => Carbon::today()->subDays(25)->toDateString(),
            'motif' => 'Mammite clinique quartier avant droit',
            'diagnostic' => 'Mammite a streptocoques, reponse rapide au traitement.',
            'dose' => '1 injection par jour pendant 3 jours',
            'cout' => 58000,
            'quantite_utilisee' => 3,
            'delai_attente_jours' => 4,
        ]);

        $this->traitements->enregistrer($vaches->get(1) ?? $vaches->first(), [
            'campagne_id' => $campagne->id,
            'intrant_id' => $medicament->id,
            'date' => Carbon::today()->subDay()->toDateString(),
            'motif' => 'Fievre et chute d\'appetit',
            'diagnostic' => 'Suspicion d\'infection respiratoire, a revoir dans 48 heures.',
            'dose' => '1 injection par jour pendant 3 jours',
            'cout' => 62000,
            'quantite_utilisee' => 3,
            'delai_attente_jours' => 4,
        ]);
    }

    /**
     * Traites du matin et du soir sur la periode simulee.
     *
     * Le volume suit une courbe de lactation : montee rapide jusqu'au pic
     * vers le 60e jour, puis decroissance lente. Sans cette forme, le
     * modele de prevision n'aurait rien a apprendre.
     *
     * @param  Collection<int, Bovin>  $vaches
     */
    private function traites(Campagne $campagne, Collection $vaches, User $trayeur): void
    {
        Auth::login($trayeur);

        for ($recul = self::JOURS_SIMULES; $recul >= 0; $recul--) {
            $jour = Carbon::today()->subDays($recul);

            foreach ($vaches as $vache) {
                $joursDeLactation = max(1, $vache->date_dernier_velage->diffInDays($jour));

                foreach (['matin' => 0.56, 'soir' => 0.44] as $moment => $part) {
                    $litres = round($this->courbeDeLactation($joursDeLactation) * $part, 2);

                    if ($litres <= 0) {
                        continue;
                    }

                    $this->productions->enregistrer($campagne, $vache, [
                        'date' => $jour->toDateString(),
                        'moment' => $moment,
                        'litres' => $litres,
                        'taux_matiere_grasse' => round(fake()->randomFloat(2, 3.5, 4.4), 2),
                        'taux_proteine' => round(fake()->randomFloat(2, 3.0, 3.5), 2),
                    ]);
                }
            }
        }
    }

    /**
     * Fonction de Wood, le modele classique de la courbe de lactation :
     * production = a * t^b * exp(-c * t). Un bruit leger est ajoute pour
     * que les volumes ne soient pas parfaitement lisses.
     */
    private function courbeDeLactation(int $jours): float
    {
        if ($jours > 320) {
            return 0.0;
        }

        $base = 11.5 * ($jours ** 0.21) * exp(-0.0032 * $jours);

        return max(0.0, round($base * fake()->randomFloat(3, 0.92, 1.08), 2));
    }

    /**
     * Charges courantes de la campagne.
     *
     * Sans elles, le cout de revient au litre serait absurde : les soins
     * seuls ne representent presque rien face a l'alimentation et a la main
     * d'oeuvre, qui font l'essentiel du cout d'un litre de lait.
     */
    private function charges(Campagne $campagne, User $comptable): void
    {
        Auth::login($comptable);

        $postes = [
            ['alimentation', 'Achat de provende laitiere', 1_250_000, 15],
            ['main_doeuvre', 'Salaires du mois', 1_800_000, 30],
            ['energie', 'Electricite et carburant', 420_000, 30],
            ['transport', 'Collecte et livraison du lait', 310_000, 15],
            ['materiel', 'Entretien de la salle de traite', 680_000, 45],
        ];

        foreach ($postes as [$categorie, $libelle, $montant, $periode]) {
            for ($recul = self::JOURS_SIMULES; $recul >= 0; $recul -= $periode) {
                Depense::factory()->create([
                    'exploitation_id' => $campagne->exploitation_id,
                    'campagne_id' => $campagne->id,
                    'user_id' => $comptable->id,
                    'categorie' => $categorie,
                    'date' => Carbon::today()->subDays($recul),
                    'montant' => $montant,
                    'description' => $libelle,
                ]);
            }
        }
    }

    private function rations(Campagne $campagne, Intrant $aliment): void
    {
        for ($recul = self::JOURS_SIMULES; $recul >= 0; $recul -= 3) {
            $this->stock->consommer($aliment, 45, [
                'campagne_id' => $campagne->id,
                'date' => Carbon::today()->subDays($recul)->toDateString(),
                'motif' => 'Ration de trois jours',
            ]);
        }
    }

    /**
     * Livraisons a la laiterie : une par semaine, emise donc signee, et la
     * plus ancienne deja encaissee. La derniere reste au brouillon pour que
     * la demonstration montre aussi l'emission.
     */
    private function ventes(Exploitation $exploitation, Campagne $campagne, User $comptable): void
    {
        Auth::login($comptable);

        $laiterie = Client::factory()->create([
            'exploitation_id' => $exploitation->id,
            'nom' => 'Laiterie Tiko Ambatolampy',
            'type' => 'laiterie',
            'telephone' => '+261 '.fake()->numerify('## ## ### ##'),
            'adresse' => 'Zone industrielle, Antsirabe',
        ]);

        Client::factory()->particulier()->create([
            'exploitation_id' => $exploitation->id,
        ]);

        $semaine = 0;

        for ($recul = self::JOURS_SIMULES; $recul >= 0; $recul -= 7) {
            $fin = Carbon::today()->subDays($recul);

            // La quantite livree est celle qui a reellement ete traite dans
            // la semaine, lait ecarte deduit. Un chiffre tire au hasard
            // aurait rendu le cout de revient au litre incoherent.
            $quantite = (float) Production::withoutGlobalScopes()
                ->where('exploitation_id', $exploitation->id)
                ->whereBetween('date', [$fin->copy()->subDays(6)->toDateString(), $fin->toDateString()])
                ->where('lait_ecarte', false)
                ->sum('litres');

            if ($quantite <= 0) {
                continue;
            }

            $recette = $this->recettes->creer($laiterie, [
                'campagne_id' => $campagne->id,
                'type' => 'lait',
                'date' => $fin->toDateString(),
                'quantite' => round($quantite, 2),
                'prix_unitaire' => 1550,
            ]);

            // La derniere livraison reste au brouillon : elle sert a montrer
            // l'emission et la signature depuis l'interface.
            if ($recul < 7) {
                continue;
            }

            $this->recettes->emettre($recette);

            if ($semaine < 3) {
                $this->recettes->encaisser($recette, 'mobile_money', 'MVOLA-'.fake()->numerify('##########'));
            }

            $semaine++;
        }
    }

    /**
     * Scelle chaque journee passee : la racine de Merkle du jour est
     * calculee et signee, comme le fait la tache nocturne.
     */
    private function sceller(Exploitation $exploitation): void
    {
        for ($recul = self::JOURS_SIMULES; $recul >= 1; $recul--) {
            $this->merkle->scellerJournee(
                $exploitation->id,
                Carbon::today()->subDays($recul)->toDateString(),
            );
        }
    }
}
