<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JournalAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Piste d'audit, en lecture seule.
 *
 * Aucune methode d'ecriture n'est exposee, et la policy refuse de toute
 * facon create, update et delete, y compris au super-admin.
 */
class JournalAuditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', JournalAudit::class);

        $filtres = $request->validate([
            'action' => ['nullable', Rule::in(['creation', 'modification', 'suppression', 'connexion', 'deconnexion', 'acces_refuse'])],
            'entite_type' => ['nullable', 'string', 'max:255'],
            'entite_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'depuis' => ['nullable', 'date'],
            'jusqua' => ['nullable', 'date'],
            'par_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $lignes = JournalAudit::query()
            ->with('utilisateur:id,nom,role')
            ->when($filtres['action'] ?? null, fn ($q, $a) => $q->where('action', $a))
            ->when($filtres['entite_type'] ?? null, fn ($q, $t) => $q->where('entite_type', 'like', '%'.$t))
            ->when($filtres['entite_id'] ?? null, fn ($q, $id) => $q->where('entite_id', $id))
            ->when($filtres['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filtres['depuis'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d))
            ->when($filtres['jusqua'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d))
            ->orderByDesc('id')
            ->paginate($filtres['par_page'] ?? 50)
            ->withQueryString();

        return response()->json([
            'data' => $lignes->getCollection()->map(fn (JournalAudit $ligne) => $this->presenter($ligne))->all(),
            'meta' => [
                'page_courante' => $lignes->currentPage(),
                'par_page' => $lignes->perPage(),
                'total' => $lignes->total(),
            ],
        ]);
    }

    public function show(JournalAudit $journalAudit): JsonResponse
    {
        $this->authorize('view', $journalAudit);

        return response()->json([
            'data' => $this->presenter($journalAudit->load('utilisateur')) + [
                'anciennes_valeurs' => $journalAudit->anciennes_valeurs,
                'nouvelles_valeurs' => $journalAudit->nouvelles_valeurs,
                'empreinte' => $journalAudit->hash,
                'empreinte_precedente' => $journalAudit->previous_hash,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presenter(JournalAudit $ligne): array
    {
        return [
            'id' => $ligne->id,
            'action' => $ligne->action,
            'entite' => $ligne->entite_type === null ? null : class_basename($ligne->entite_type),
            'entite_id' => $ligne->entite_id,
            'auteur' => $ligne->utilisateur === null ? null : [
                'id' => $ligne->utilisateur->id,
                'nom' => $ligne->utilisateur->nom,
                'role' => $ligne->utilisateur->role,
            ],
            'adresse_ip' => $ligne->adresse_ip,
            'date' => $ligne->created_at?->toIso8601String(),
        ];
    }
}
