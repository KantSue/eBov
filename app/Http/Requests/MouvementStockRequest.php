<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Mouvement de stock demande par l'API.
 *
 * La validation ne verifie pas que le stock suffit, et c'est volontaire :
 * entre le moment ou elle regarderait et le moment ou le service ecrirait,
 * un autre utilisateur peut avoir vide le stock. Seul le controle fait sous
 * verrou dans la transaction est fiable ; le verifier deux fois donnerait
 * l'illusion d'une securite que la validation ne peut pas offrir.
 */
class MouvementStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        $intrant = $this->route('intrant');
        $capacite = match ($this->input('type')) {
            'entree' => 'entrer',
            'ajustement' => 'ajuster',
            default => 'consommer',
        };

        return $this->user()->can($capacite, $intrant);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $exploitation = $this->user()->exploitation_id;

        return [
            'type' => ['required', Rule::in(['entree', 'sortie', 'consommation', 'ajustement'])],
            // Pour un ajustement, c'est le stock reel constate ; pour les
            // autres, la quantite du mouvement.
            'quantite' => ['required', 'numeric', 'min:0'],
            'cout_unitaire' => ['nullable', 'numeric', 'min:0', 'prohibited_unless:type,entree'],
            'date' => ['nullable', 'date', 'before_or_equal:today'],
            'date_peremption' => ['nullable', 'date', 'after:today'],
            'motif' => ['nullable', 'string', 'max:255', 'required_if:type,ajustement'],
            'campagne_id' => [
                'nullable',
                Rule::exists('campagnes', 'id')->where('exploitation_id', $exploitation),
            ],
            'activite_id' => [
                'nullable',
                Rule::exists('activites', 'id')->where('exploitation_id', $exploitation),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motif.required_if' => 'Un ajustement de stock doit etre justifie.',
            'cout_unitaire.prohibited_unless' => 'Le cout unitaire ne se renseigne que sur une entree.',
        ];
    }
}
