<?php

namespace App\Http\Requests;

use App\Models\Activite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Recherche, filtres, tri et pagination du journal des activites.
 *
 * Les colonnes de tri sont enumerees plutot que reprises telles quelles :
 * passer directement une chaine de l'utilisateur a orderBy() permettrait
 * d'injecter du SQL, et de toute facon trier sur une colonne chiffree
 * n'aurait aucun sens.
 *
 * La taille de page est bornee : sans plafond, un appel avec par_page=100000
 * suffirait a mettre le serveur a genoux.
 */
class FiltreActiviteRequest extends FormRequest
{
    public const TRIS_AUTORISES = ['date', 'type', 'cout', 'created_at'];

    private const PAR_PAGE_MAX = 100;

    private const PAR_PAGE_DEFAUT = 25;

    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Activite::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $exploitation = $this->user()->exploitation_id;

        return [
            'recherche' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(Activite::TYPES)],
            'campagne_id' => [
                'nullable',
                Rule::exists('campagnes', 'id')->where('exploitation_id', $exploitation),
            ],
            'bovin_id' => [
                'nullable',
                Rule::exists('bovins', 'id')->where('exploitation_id', $exploitation),
            ],
            'unite_production_id' => [
                'nullable',
                Rule::exists('unites_production', 'id')->where('exploitation_id', $exploitation),
            ],
            'user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('exploitation_id', $exploitation),
            ],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
            'tri' => ['nullable', Rule::in(self::TRIS_AUTORISES)],
            'ordre' => ['nullable', Rule::in(['asc', 'desc'])],
            'par_page' => ['nullable', 'integer', 'min:1', 'max:'.self::PAR_PAGE_MAX],
        ];
    }

    /**
     * Filtres prets a passer au scope du modele.
     *
     * @return array<string, mixed>
     */
    public function filtres(): array
    {
        return $this->safe()->only([
            'recherche',
            'type',
            'campagne_id',
            'bovin_id',
            'unite_production_id',
            'user_id',
            'date_debut',
            'date_fin',
        ]);
    }

    public function colonneDeTri(): string
    {
        return $this->input('tri', 'date');
    }

    public function sensDuTri(): string
    {
        return $this->input('ordre', 'desc');
    }

    public function parPage(): int
    {
        return (int) $this->input('par_page', self::PAR_PAGE_DEFAUT);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_fin.after_or_equal' => 'La date de fin ne peut pas preceder la date de debut.',
            'tri.in' => 'Tri possible sur : '.implode(', ', self::TRIS_AUTORISES).'.',
        ];
    }
}
