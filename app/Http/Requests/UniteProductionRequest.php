<?php

namespace App\Http\Requests;

use App\Models\UniteProduction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UniteProductionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $unite = $this->route('unite_production');

        return $unite instanceof UniteProduction
            ? $this->user()->can('update', $unite)
            : $this->user()->can('create', UniteProduction::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unite = $this->route('unite_production');

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('unites_production', 'code')
                    ->where('exploitation_id', $this->user()->exploitation_id)
                    ->ignore($unite instanceof UniteProduction ? $unite->id : null),
            ],
            'nom' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['etable', 'paturage', 'nurserie', 'salle_traite', 'autre'])],
            'capacite' => ['nullable', 'integer', 'min:0'],
            'superficie_ha' => ['nullable', 'numeric', 'min:0'],
            'localisation' => ['nullable', 'string', 'max:255'],
            'etat' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
            'date_creation' => ['required', 'date', 'before_or_equal:today'],
        ];
    }
}
