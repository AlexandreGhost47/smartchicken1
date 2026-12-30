<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    /**
     * Afficher la liste paginée des utilisateurs.
     */
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(
            User::with('roles')->paginate(10)
        );
    }

    /**
     * Créer un utilisateur.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $roleIds = $data['role_ids'] ?? [];

            unset($data['role_ids']);

            $user = User::create($data);

            $user->roles()->sync($roleIds);

            return $user->load('roles');
        });

        return (new UserResource($user))
            ->additional([
                'message' => 'Utilisateur créé avec succès.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Afficher les détails d'un utilisateur.
     */
    public function show(User $user): UserResource
    {
        return new UserResource(
            $user->load('roles')
        );
    }

    /**
     * Modifier un utilisateur.
     */
    public function update(
        UpdateUserRequest $request,
        User $user
    ): UserResource {
        $data = $request->validated();

        $rolesWereProvided = array_key_exists('role_ids', $data);

        $roleIds = $data['role_ids'] ?? [];

        unset($data['role_ids']);

        DB::transaction(function () use (
            $data,
            $user,
            $rolesWereProvided,
            $roleIds
        ) {
            if (! empty($data)) {
                $user->update($data);
            }

            if ($rolesWereProvided) {
                $user->roles()->sync($roleIds);
            }
        });

        return new UserResource(
            $user->fresh()->load('roles')
        );
    }

    /**
     * Supprimer un utilisateur.
     */
    public function destroy(User $user): JsonResponse
    {
        $wasDeleted = DB::transaction(function () use ($user): bool {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->getKey());

            if ($lockedUser->produits()->exists() || $lockedUser->commandes()->exists()) {
                return false;
            }

            $lockedUser->roles()->detach();
            $lockedUser->delete();

            return true;
        });

        if (! $wasDeleted) {
            return response()->json([
                'message' => 'Impossible de supprimer cet utilisateur : il possède des produits ou des commandes.',
                'conseil' => 'Désactive plutôt ce compte en définissant statut_user à inactif.',
            ], 409);
        }

        return response()->json(null, 204);
    }
}
