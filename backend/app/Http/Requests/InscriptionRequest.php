<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class InscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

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

            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Cette adresse est deja utilisee par un compte.',
            'password.confirmed' => 'Les deux mots de passe ne correspondent pas.',
            'exploitation_nom.required' => 'Le nom de l\'exploitation est obligatoire.',
        ];
    }
}
