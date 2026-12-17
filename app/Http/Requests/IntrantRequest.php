<?php

namespace App\Http\Requests;

use App\Models\Intrant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IntrantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $intrant = $this->route('intrant');

        return $intrant instanceof Intrant
            ? $this->user()->can('update', $intrant)
            : $this->user()->can('create', Intrant::class);
    }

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

    public function messages(): array
    {
        return [
            'nom.unique' => 'Cet intrant existe deja dans votre catalogue.',
        ];
    }
}
