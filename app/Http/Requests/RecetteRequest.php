<?php

namespace App\Http\Requests;

use App\Models\Recette;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Creation ou correction d'une recette.
 */
class RecetteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $recette = $this->route('recette');

        return $recette instanceof Recette
            ? $this->user()->can('update', $recette)
            : $this->user()->can('create', Recette::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $exploitation = $this->user()->exploitation_id;

        return [
            'client_id' => [
                'required',
                Rule::exists('clients', 'id')->where('exploitation_id', $exploitation),
            ],
            'campagne_id' => [
                'nullable',
                Rule::exists('campagnes', 'id')->where('exploitation_id', $exploitation),
            ],
            'bovin_id' => [
                'nullable',
                Rule::exists('bovins', 'id')->where('exploitation_id', $exploitation),
            ],
            'type' => ['required', Rule::in(['lait', 'animal', 'fumier', 'autre'])],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'quantite' => ['nullable', 'numeric', 'min:0'],
            'prix_unitaire' => ['nullable', 'numeric', 'min:0'],
            'montant' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validateur): void {
                // Une vente de lait sert de bon de livraison : sans volume
                // ni prix, le document signe ne prouverait rien d'utile.
                if ($this->input('type') === 'lait') {
                    foreach (['quantite', 'prix_unitaire'] as $champ) {
                        if ($this->input($champ) === null) {
                            $validateur->errors()->add(
                                $champ,
                                'Une vente de lait doit porter les litres livres et le prix au litre.',
                            );
                        }
                    }
                }

                if ($this->input('type') === 'animal' && $this->input('bovin_id') === null) {
                    $validateur->errors()->add('bovin_id', 'Indiquez l\'animal vendu.');
                }

                if ($this->input('montant') === null
                    && ($this->input('quantite') === null || $this->input('prix_unitaire') === null)) {
                    $validateur->errors()->add(
                        'montant',
                        'Donnez un montant, ou une quantite et un prix unitaire pour le calculer.',
                    );
                }
            },
        ];
    }
}
