<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConnexionRequest extends FormRequest
{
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
            'email' => ['required', 'email:rfc', 'max:150'],
            'password' => ['required', 'string'],
            // Nom de l'appareil, pour que l'utilisateur puisse revoquer un
            // jeton precis sans deconnecter tous ses appareils.
            'appareil' => ['nullable', 'string', 'max:50'],
        ];
    }
}
