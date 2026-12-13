<?php

namespace App\Http\Requests;

use App\Models\Intrant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation ou modification d'un intrant.
 *
 * quantite_disponible ne figure volontairement pas dans les regles : ce
 * solde n'appartient qu'a StockService, qui le calcule a partir des
 * mouvements. Le laisser modifiable ici offrirait un moyen de faire
 * apparaitre du stock sans trace, ce que tout le reste du module cherche a
 * empecher. Pour corriger un solde, il y a la route d'ajustement.
 */
class IntrantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $intrant = $this->route('intrant');

        return $intrant instanceof Intrant
            ? $this->user()->can('update', $intrant)
            : $this->user()->can('create', Intrant::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $intrant = $this->route('intrant');

        return [
            'nom' => [
                'required',
                'string',
                'max:150',
                Rule::unique('intrants', 'nom')
                    ->where('exploitation_id', $this->user()->exploitation_id)
                    ->ignore($intrant instanceof Intrant ? $intrant->id : null),
            ],
            'categorie' => ['required', Rule::in(['aliment', 'medicament', 'vaccin', 'semence', 'consommable'])],
            'unite' => ['required', 'string', 'max:20'],
            'seuil_alerte' => ['nullable', 'numeric', 'min:0'],
            'delai_attente_lait_jours' => ['nullable', 'integer', 'min:0', 'max:180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.unique' => 'Cet intrant existe deja dans votre catalogue.',
        ];
    }
}
