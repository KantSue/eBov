<?php

namespace App\Http\Requests;

use App\Models\Bovin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Fiche d'un animal.
 *
 * Le numero de boucle est unique par exploitation et non globalement : deux
 * elevages peuvent parfaitement utiliser le meme numero, c'est leur systeme
 * d'identification interne.
 */
class BovinRequest extends FormRequest
{
    public function authorize(): bool
    {
        $bovin = $this->route('bovin');

        return $bovin instanceof Bovin
            ? $this->user()->can('update', $bovin)
            : $this->user()->can('create', Bovin::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $exploitation = $this->user()->exploitation_id;
        $bovin = $this->route('bovin');

        return [
            'unite_production_id' => [
                'required',
                Rule::exists('unites_production', 'id')->where('exploitation_id', $exploitation),
            ],
            'mere_id' => [
                'nullable',
                Rule::exists('bovins', 'id')->where('exploitation_id', $exploitation),
            ],
            'numero_boucle' => [
                'required',
                'string',
                'max:30',
                Rule::unique('bovins', 'numero_boucle')
                    ->where('exploitation_id', $exploitation)
                    ->ignore($bovin instanceof Bovin ? $bovin->id : null),
            ],
            'nom' => ['nullable', 'string', 'max:50'],
            'race' => ['required', 'string', 'max:50'],
            'sexe' => ['required', Rule::in(['F', 'M'])],
            'date_naissance' => ['required', 'date', 'before_or_equal:today'],
            'statut' => ['required', Rule::in([
                'veau', 'genisse', 'gestante', 'en_lactation', 'tarie', 'reformee', 'vendue', 'morte',
            ])],
            'rang_lactation' => ['nullable', 'integer', 'min:0', 'max:20'],
            'date_dernier_velage' => ['nullable', 'date', 'before_or_equal:today'],
            'prix_acquisition' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validateur): void {
                $this->verifierCoherenceSexe($validateur);
                $this->verifierMere($validateur);
                $this->verifierVelageApresNaissance($validateur);
            },
        ];
    }

    private function verifierCoherenceSexe(Validator $validateur): void
    {
        $statutsFemelles = ['genisse', 'gestante', 'en_lactation', 'tarie'];

        if ($this->input('sexe') === 'M' && in_array($this->input('statut'), $statutsFemelles, true)) {
            $validateur->errors()->add('statut', 'Ce statut ne s\'applique qu\'a une femelle.');
        }
    }

    private function verifierMere(Validator $validateur): void
    {
        if ($this->input('mere_id') === null) {
            return;
        }

        $bovin = $this->route('bovin');

        if ($bovin instanceof Bovin && (int) $this->input('mere_id') === $bovin->id) {
            $validateur->errors()->add('mere_id', 'Un animal ne peut pas etre sa propre mere.');

            return;
        }

        $mere = Bovin::find($this->input('mere_id'));

        if ($mere !== null && $mere->sexe !== 'F') {
            $validateur->errors()->add('mere_id', 'La mere designee n\'est pas une femelle.');
        }
    }

    private function verifierVelageApresNaissance(Validator $validateur): void
    {
        $velage = $this->date('date_dernier_velage');
        $naissance = $this->date('date_naissance');

        if ($velage !== null && $naissance !== null && $velage->lessThan($naissance)) {
            $validateur->errors()->add(
                'date_dernier_velage',
                'Le dernier velage ne peut pas preceder la naissance de l\'animal.',
            );
        }
    }
}
