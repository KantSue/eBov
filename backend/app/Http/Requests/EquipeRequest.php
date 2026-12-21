<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class EquipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $membre = $this->route('utilisateur');

        return $membre instanceof User
            ? $this->user()->can('update', $membre)
            : $this->user()->can('create', User::class);
    }

    public function rules(): array
    {
        $membre = $this->route('utilisateur');
        $creation = ! $membre instanceof User;

        $rolesAssignables = array_values(array_diff(User::ROLES, ['super_admin']));

        return [
            'nom' => [$creation ? 'required' : 'sometimes', 'string', 'max:100'],
            'email' => [
                $creation ? 'required' : 'sometimes',
                'email:rfc',
                'max:150',
                Rule::unique('users', 'email')->ignore($creation ? null : $membre->id),
            ],
            'telephone' => ['nullable', 'string', 'max:30'],
            'role' => [$creation ? 'required' : 'sometimes', Rule::in($rolesAssignables)],
            'actif' => ['sometimes', 'boolean'],
            'password' => [$creation ? 'required' : 'sometimes', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'role.in' => 'Ce role ne peut pas etre attribue depuis une exploitation.',
            'email.unique' => 'Cette adresse est deja utilisee par un compte.',
        ];
    }
}
