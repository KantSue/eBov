<?php

namespace App\Http\Requests;

use App\Models\Activite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Creation ou correction d'une activite technique.
 */
class ActiviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activite = $this->route('activite');

        return $activite instanceof Activite
            ? $this->user()->can('update', $activite)
            : $this->user()->can('create', Activite::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $exploitation = $this->user()->exploitation_id;

        return [
            'campagne_id' => [
                'required',
                Rule::exists('campagnes', 'id')->where('exploitation_id', $exploitation),
            ],
            'bovin_id' => [
                'nullable',
                Rule::exists('bovins', 'id')->where('exploitation_id', $exploitation),
            ],
            'type' => ['required', Rule::in(Activite::TYPES)],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:1000'],
            'valeur_numerique' => ['nullable', 'numeric'],
            'cout' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validateur): void {
                // Une vaccination ou une pesee sans animal ne veut rien
                // dire : la saisie serait perdue dans le journal.
                if (in_array($this->input('type'), Activite::TYPES_INDIVIDUELS, true)
                    && $this->input('bovin_id') === null) {
                    $validateur->errors()->add(
                        'bovin_id',
                        'Ce type d\'activite concerne un animal precis : indiquez lequel.',
                    );
                }

                if ($this->input('type') === 'pesee' && $this->input('valeur_numerique') === null) {
                    $validateur->errors()->add('valeur_numerique', 'Une pesee demande un poids en kilogrammes.');
                }
            },
        ];
    }
}
