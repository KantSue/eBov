<?php

namespace App\Services;

use App\Models\Exploitation;
use App\Models\User;
use App\Services\Crypto\GestionCles;
use Illuminate\Support\Facades\DB;

class ServiceInscription
{
    public function __construct(
        private readonly GestionCles $cles,
        private readonly ServiceAudit $audit,
    ) {}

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
