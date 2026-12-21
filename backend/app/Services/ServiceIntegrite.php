<?php

namespace App\Services;

use App\Models\JournalAudit;
use App\Models\Production;
use App\Models\Recette;
use App\Models\Traitement;

class ServiceIntegrite
{
    public const CHAINES = [
        'productions' => Production::class,
        'traitements' => Traitement::class,
        'recettes' => Recette::class,
        'journal_audit' => JournalAudit::class,
    ];

    public function verifierChaine(string $modele, int $exploitationId): array
    {
        $lignes = $modele::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->orderBy('id')
            ->get();

        $modifiees = [];
        $rompus = [];
        $attendue = null;

        foreach ($lignes as $ligne) {
            if ($ligne->previous_hash !== $attendue) {
                $rompus[] = $ligne->id;
            }

            if (! $ligne->empreinteEstCoherente()) {
                $modifiees[] = $ligne->id;
            }

            $attendue = $ligne->hash;
        }

        return [
            'total' => $lignes->count(),
            'intacte' => $modifiees === [] && $rompus === [],
            'lignes_modifiees' => $modifiees,
            'maillons_rompus' => $rompus,
        ];
    }

    public function verifierToutesLesChaines(int $exploitationId): array
    {
        $rapport = [];

        foreach (self::CHAINES as $nom => $modele) {
            $rapport[$nom] = $this->verifierChaine($modele, $exploitationId);
        }

        return $rapport;
    }

    public function toutEstIntact(array $rapport): bool
    {
        foreach ($rapport as $chaine) {
            if (! $chaine['intacte']) {
                return false;
            }
        }

        return true;
    }
}
