<?php

namespace App\Http\Requests;

use App\Models\Campagne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampagneRequest extends FormRequest
{
    public function authorize(): bool
    {
        $campagne = $this->route('campagne');

        return $campagne instanceof Campagne
            ? $this->user()->can('update', $campagne)
            : $this->user()->can('create', Campagne::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'unite_production_id' => [
                'required',
                Rule::exists('unites_production', 'id')
                    ->where('exploitation_id', $this->user()->exploitation_id),
            ],
            'nom' => ['required', 'string', 'max:150'],
            'type_production' => ['required', Rule::in(['lait', 'viande', 'mixte'])],
            'date_debut' => ['required', 'date'],
            // Une campagne qui finirait avant d'avoir commence n'aurait
            // aucun sens, et fausserait tous les calculs de duree.
            'date_fin_prevue' => ['required', 'date', 'after:date_debut'],
            'statut' => ['required', Rule::in(['planifiee', 'en_cours', 'cloturee', 'annulee'])],
            'objectif_litres' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_fin_prevue.after' => 'La fin prevue doit suivre le debut de la campagne.',
        ];
    }
}
