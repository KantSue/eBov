<?php

namespace App\Http\Requests;

use App\Models\Depense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $depense = $this->route('depense');

        return $depense instanceof Depense
            ? $this->user()->can('update', $depense)
            : $this->user()->can('create', Depense::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'campagne_id' => [
                'nullable',
                Rule::exists('campagnes', 'id')->where('exploitation_id', $this->user()->exploitation_id),
            ],
            'categorie' => ['required', Rule::in(Depense::CATEGORIES)],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'montant' => ['required', 'numeric', 'gt:0'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'montant.gt' => 'Une depense nulle ou negative n\'a pas de sens : utilisez une recette.',
        ];
    }
}
