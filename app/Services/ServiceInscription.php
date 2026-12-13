<?php

namespace App\Services;

use App\Models\Exploitation;
use App\Models\User;
use App\Services\Crypto\GestionCles;
use Illuminate\Support\Facades\DB;

/**
 * Inscription d'une nouvelle exploitation sur la plateforme.
 *
 * L'ordre des operations compte, et c'est la seule subtilite du service :
 *
 *   1. l'exploitation est creee sans ses donnees sensibles, car elle n'a
 *      pas encore d'identifiant, donc pas encore de cle ;
 *   2. son trousseau est genere (cle AES enveloppee, paire RSA) ;
 *   3. alors seulement NIF et telephone sont enregistres, chiffres.
 *
 * Le tout dans une transaction : une exploitation sans trousseau serait
 * inutilisable, un trousseau sans exploitation serait orphelin. Si la
 * generation des cles echoue, l'inscription entiere est annulee et
 * l'utilisateur peut recommencer sans laisser de compte a moitie cree.
 */
class ServiceInscription
{
    public function __construct(
        private readonly GestionCles $cles,
        private readonly ServiceAudit $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $donnees  exploitation_nom, exploitation_adresse,
     *                                         exploitation_nif, exploitation_telephone,
     *                                         nom, email, password, telephone
     */
    public function inscrire(array $donnees): User
    {
        return DB::transaction(function () use ($donnees): User {
            $exploitation = Exploitation::create([
                'nom' => $donnees['exploitation_nom'],
                'adresse' => $donnees['exploitation_adresse'] ?? null,
                'statut' => 'active',
                'date_inscription' => now()->toDateString(),
            ]);

            $this->cles->creerTrousseau($exploitation);

            // Le trousseau existe : les colonnes sensibles peuvent etre
            // chiffrees. Tenter de les ecrire plus tot leverait une erreur,
            // et c'est voulu : mieux vaut echouer que stocker en clair.
            if (! empty($donnees['exploitation_nif']) || ! empty($donnees['exploitation_telephone'])) {
                $exploitation->update([
                    'nif' => $donnees['exploitation_nif'] ?? null,
                    'telephone' => $donnees['exploitation_telephone'] ?? null,
                ]);
            }

            $gerant = User::create([
                'exploitation_id' => $exploitation->id,
                'nom' => $donnees['nom'],
                'email' => $donnees['email'],
                'password' => $donnees['password'],
                'telephone' => $donnees['telephone'] ?? null,
                'role' => 'gerant',
                'actif' => true,
            ]);

            $this->audit->journaliser('creation', $exploitation, null, [
                'nom' => $exploitation->nom,
                'gerant' => $gerant->email,
            ], $gerant);

            return $gerant;
        });
    }
}
