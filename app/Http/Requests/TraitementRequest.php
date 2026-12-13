<?php

namespace App\Http\Requests;

use App\Models\Intrant;
use App\Models\Traitement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Enregistrement d'un soin.
 *
 * La regle la plus utile ici est la derniere : si le produit administre
 * impose un delai d'attente, on refuse un delai saisi plus court. Laisser
 * passer un delai raccourci ferait livrer du lait sous antibiotique en toute
 * bonne foi, avec une trace montrant que l'application l'avait accepte.
 */
class TraitementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Traitement::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $exploitation = $this->user()->exploitation_id;

        return [
            'bovin_id' => [
                'required',
                Rule::exists('bovins', 'id')->where('exploitation_id', $exploitation),
            ],
            'campagne_id' => [
                'nullable',
                Rule::exists('campagnes', 'id')->where('exploitation_id', $exploitation),
            ],
            'intrant_id' => [
                'nullable',
                Rule::exists('intrants', 'id')->where('exploitation_id', $exploitation),
            ],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'motif' => ['required', 'string', 'max:150'],
            'diagnostic' => ['nullable', 'string', 'max:2000'],
            'dose' => ['nullable', 'string', 'max:50'],
            'cout' => ['nullable', 'numeric', 'min:0'],
            'quantite_utilisee' => ['nullable', 'numeric', 'gt:0', 'required_with:intrant_id'],
            'delai_attente_jours' => ['nullable', 'integer', 'min:0', 'max:180'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validateur): void {
                $intrant = $this->input('intrant_id') === null
                    ? null
                    : Intrant::find($this->input('intrant_id'));

                if ($intrant === null || ! $intrant->imposeUnDelaiAttente()) {
                    return;
                }

                $saisi = $this->input('delai_attente_jours');

                if ($saisi !== null && (int) $saisi < $intrant->delai_attente_lait_jours) {
                    $validateur->errors()->add('delai_attente_jours', sprintf(
                        'Le produit « %s » impose au moins %d jours d\'attente : un delai plus court est refuse.',
                        $intrant->nom,
                        $intrant->delai_attente_lait_jours,
                    ));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantite_utilisee.required_with' => 'Indiquez la quantite de produit administree.',
            'date.before_or_equal' => 'On n\'enregistre pas un soin a venir.',
        ];
    }
}
