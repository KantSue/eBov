<?php

namespace App\Services;

use App\Models\Production;
use App\Models\RacineMerkle;
use App\Services\Crypto\Chiffrement;
use App\Services\Crypto\GestionCles;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ServiceMerkle
{
    public function __construct(
        private readonly Chiffrement $chiffrement,
        private readonly GestionCles $cles,
    ) {}

    public function scellerJournee(int $exploitationId, string $date): RacineMerkle
    {
        return DB::transaction(function () use ($exploitationId, $date): RacineMerkle {
            $productions = Production::withoutGlobalScopes()
                ->where('exploitation_id', $exploitationId)
                ->whereDate('date', $date)
                ->orderBy('id')
                ->get();

            $racine = RacineMerkle::withoutGlobalScopes()->updateOrCreate(
                ['exploitation_id' => $exploitationId, 'date' => $date],
                [
                    'racine' => $this->chiffrement->racineMerkle(
                        $productions->pluck('hash')->filter()->values()->all(),
                    ),
                    'nombre_feuilles' => $productions->count(),
                ],
            );
            $racine->forceFill([
                'signature' => $this->chiffrement->signer(
                    $racine->documentASigner(),
                    $this->cles->clePriveeSignature($exploitationId),
                ),
            ])->save();

            Production::withoutGlobalScopes()
                ->whereIn('id', $productions->pluck('id'))
                ->update(['racine_merkle_id' => $racine->id]);

            return $racine;
        });
    }

    public function verifierJournee(int $exploitationId, string $date): array
    {
        $racine = RacineMerkle::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->whereDate('date', $date)
            ->first();

        if ($racine === null) {
            return [
                'scellee' => false,
                'racine_valide' => false,
                'signature_valide' => false,
                'feuilles_attendues' => 0,
                'feuilles_trouvees' => 0,
            ];
        }

        $empreintes = Production::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->whereDate('date', $date)
            ->orderBy('id')
            ->pluck('hash')
            ->filter()
            ->values()
            ->all();

        return [
            'scellee' => true,
            'racine_valide' => hash_equals($racine->racine, $this->chiffrement->racineMerkle($empreintes)),
            'signature_valide' => $racine->signature !== null && $this->chiffrement->verifier(
                $racine->documentASigner(),
                $racine->signature,
                $this->cles->clePubliqueSignature($exploitationId),
            ),
            'feuilles_attendues' => $racine->nombre_feuilles,
            'feuilles_trouvees' => count($empreintes),
        ];
    }

    public function derniereJourneeScellable(): string
    {
        return Carbon::yesterday()->toDateString();
    }
}
