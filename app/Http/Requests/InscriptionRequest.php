<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Inscription d'une exploitation et de son gerant.
 *
 * C'est la seule route ouverte qui ecrit en base : elle merite donc la
 * validation la plus stricte du projet.
 */
class InscriptionRequest extends FormRequest
{
    /** Route publique : l'autorisation se fait par la validation. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'exploitation_nom' => ['required', 'string', 'max:150'],
            'exploitation_adresse' => ['nullable', 'string', 'max:255'],
            'exploitation_nif' => ['nullable', 'string', 'max:50'],
            'exploitation_telephone' => ['nullable', 'string', 'max:30'],

            'nom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150', 'unique:users,email'],
            'telephone' => ['nullable', 'string', 'max:30'],
            // Password::defaults() applique la politique definie une seule
            // fois pour toute l'application, plutot qu'une regle recopiee
            // a chaque formulaire et qui finit par diverger.
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Cette adresse est deja utilisee par un compte.',
            'password.confirmed' => 'Les deux mots de passe ne correspondent pas.',
            'exploitation_nom.required' => 'Le nom de l\'exploitation est obligatoire.',
        ];
    }
}
