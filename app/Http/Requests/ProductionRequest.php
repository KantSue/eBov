<?php

namespace App\Http\Requests;

use App\Models\Bovin;
use App\Models\Campagne;
use App\Models\Production;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Saisie d'une traite.
 *
 * Les regles vont au-dela du format : elles verifient que l'animal existe
 * dans l'exploitation de l'utilisateur, qu'il est bien en lactation, et
 * qu'on ne saisit pas deux fois la meme traite. La derniere verification est
 * doublee par une contrainte d'unicite en base : la validation previent
 * l'utilisateur proprement, la base garantit le resultat meme en cas de
 * double envoi simultane.
 */
class ProductionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Production::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // exists sans filtre suffirait a valider, mais laisserait
            // deviner les identifiants des autres exploitations : la
            // contrainte sur exploitation_id ferme cette fuite.
            'campagne_id' => [
                'required',
                Rule::exists('campagnes', 'id')->where('exploitation_id', $this->user()->exploitation_id),
            ],
            'bovin_id' => [
                'required',
                Rule::exists('bovins', 'id')->where('exploitation_id', $this->user()->exploitation_id),
            ],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'moment' => ['required', Rule::in(['matin', 'soir'])],
            'litres' => ['required', 'numeric', 'min:0', 'max:99.99'],
            'taux_matiere_grasse' => ['nullable', 'numeric', 'min:0', 'max:15'],
            'taux_proteine' => ['nullable', 'numeric', 'min:0', 'max:10'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validateur): void {
                $this->verifierAnimalEnLactation($validateur);
                $this->verifierTraiteUnique($validateur);
                $this->verifierCampagneOuverte($validateur);
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.before_or_equal' => 'On ne saisit pas une traite a venir.',
            'litres.max' => 'Un volume superieur a 99 litres pour une seule traite est tres probablement une erreur de saisie.',
        ];
    }

    private function verifierAnimalEnLactation(Validator $validateur): void
    {
        $bovin = Bovin::find($this->input('bovin_id'));

        if ($bovin === null) {
            return;
        }

        if ($bovin->sexe !== 'F') {
            $validateur->errors()->add('bovin_id', 'Seule une femelle peut etre traite.');

            return;
        }

        if (! in_array($bovin->statut, Bovin::STATUTS_PRODUCTIFS, true)) {
            $validateur->errors()->add(
                'bovin_id',
                sprintf('Le bovin %s n\'est pas en lactation (statut : %s).', $bovin->numero_boucle, $bovin->statut),
            );
        }
    }

    private function verifierTraiteUnique(Validator $validateur): void
    {
        $existe = Production::where('bovin_id', $this->input('bovin_id'))
            ->whereDate('date', $this->date('date'))
            ->where('moment', $this->input('moment'))
            ->exists();

        if ($existe) {
            $validateur->errors()->add(
                'moment',
                'Cette traite est deja enregistree pour cet animal, a cette date et a ce moment.',
            );
        }
    }

    private function verifierCampagneOuverte(Validator $validateur): void
    {
        $campagne = Campagne::find($this->input('campagne_id'));

        if ($campagne !== null && ! $campagne->estOuverte()) {
            $validateur->errors()->add('campagne_id', 'Cette campagne est cloturee : elle n\'accepte plus de saisie.');
        }
    }
}
