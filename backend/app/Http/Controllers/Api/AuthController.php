<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConnexionRequest;
use App\Http\Requests\InscriptionRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\ServiceAudit;
use App\Services\ServiceInscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly ServiceInscription $inscription,
        private readonly ServiceAudit $audit,
    ) {}

    public function register(InscriptionRequest $request): JsonResponse
    {
        $gerant = $this->inscription->inscrire($request->validated());

        return response()->json([
            'utilisateur' => new UserResource($gerant->load('exploitation')),
            'token' => $gerant->createToken('angular')->plainTextToken,
        ], 201);
    }

    public function login(ConnexionRequest $request): JsonResponse
    {
        $cle = 'connexion:'.$request->string('email').'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($cle, 5)) {
            return response()->json([
                'message' => 'Trop de tentatives. Reessayez dans '
                    .RateLimiter::availableIn($cle).' secondes.',
            ], 429);
        }
        $utilisateur = User::where('email', $request->validated('email'))->first();
        if ($utilisateur === null || ! Hash::check($request->validated('password'), $utilisateur->password)) {
            RateLimiter::hit($cle, 60);
            throw ValidationException::withMessages([
                'email' => 'Identifiants incorrects.',
            ]);
        }

        if (! $utilisateur->actif) {
            $this->audit->accesRefuse('Connexion sur un compte desactive', $utilisateur);

            return response()->json(['message' => 'Ce compte est desactive.'], 403);
        }

        if ($utilisateur->exploitation !== null && ! $utilisateur->exploitation->estActive()) {
            $this->audit->accesRefuse('Connexion sur une exploitation suspendue', $utilisateur);

            return response()->json(['message' => 'Cette exploitation est suspendue.'], 403);
        }

        RateLimiter::clear($cle);
        $this->audit->connexion($utilisateur);

        return response()->json([
            'utilisateur' => new UserResource($utilisateur->load('exploitation')),
            'token' => $utilisateur->createToken(
                $request->validated('appareil') ?? 'angular',
            )->plainTextToken,
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('exploitation'));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->audit->deconnexion($request->user());

        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Deconnecte.']);
    }
}
