<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;

class JwtAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifiant' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('login_user', $data['identifiant'])
            ->orWhere('email', $data['identifiant'])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Identifiant ou mot de passe incorrect.'], 401);
        }

        if (strtolower($user->statut_user) !== 'actif') {
            return response()->json(['message' => 'Ce compte est suspendu. Contactez l’administrateur.'], 403);
        }

        return $this->tokenResponse(auth('api')->login($user), $user);
    }

    public function me(Request $request): JsonResponse
    {
        return (new UserResource($request->user()->load('roles')))
            ->response()
            ->setStatusCode(200);
    }

    public function refresh(): JsonResponse
    {
        try {
            $token = auth('api')->refresh();
        } catch (JWTException) {
            return response()->json(['message' => 'Jeton invalide ou expiré : reconnectez-vous.'], 401);
        }

        $user = auth('api')->setToken($token)->user();

        if (! $user || strtolower($user->statut_user) !== 'actif') {
            return response()->json(['message' => 'Ce compte est suspendu. Contactez l’administrateur.'], 403);
        }

        return $this->tokenResponse($token, $user);
    }

    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    private function tokenResponse(string $token, User $user): JsonResponse
    {
        return response()->json([
            'token' => $token,
            'type' => 'Bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user' => new UserResource($user->load('roles')),
        ]);
    }
}
