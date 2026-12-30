<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nom_user' => ['required', 'string', 'max:255'],
            'phone_user' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'sexe_user' => ['nullable', Rule::in(['M', 'F'])],
            'login_user' => ['required', 'string', 'max:255', 'unique:users,login_user'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        [$user, $token] = DB::transaction(function () use ($data): array {
            $user = User::create($data);
            $clientRole = Role::firstOrCreate(['label' => 'client']);
            $user->roles()->sync([$clientRole->getKey()]);
            $user->load('roles');

            return [$user, $user->createToken('smartchicken')->plainTextToken];
        });

        return response()->json([
            'token' => $token,
            'type' => 'Bearer',
            'user' => new UserResource($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login_user' => ['required_without:identifiant', 'string'],
            'identifiant' => ['required_without:login_user', 'string'],
            'password' => ['required', 'string'],
            'appareil' => ['nullable', 'string', 'max:100'],
        ]);

        $identifier = $data['identifiant'] ?? $data['login_user'];
        $user = User::query()
            ->where('login_user', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Identifiant ou mot de passe incorrect.'], 401);
        }

        if (strtolower($user->statut_user) !== 'actif') {
            return response()->json(['message' => 'Ce compte est suspendu. Contactez l’administrateur.'], 403);
        }

        return response()->json([
            'token' => $user->createToken($data['appareil'] ?? 'smartchicken')->plainTextToken,
            'type' => 'Bearer',
            'user' => new UserResource($user->load('roles')),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return (new UserResource($request->user()->load('roles')))
            ->response()
            ->setStatusCode(200);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }
}
