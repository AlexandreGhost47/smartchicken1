<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['login_user' => 'required|string','password' => 'required|string',]);

        $user = User::where('login_user', $data['login_user'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Identifiants invalides'],401);
        }

        if ($user->statut_user !== 'actif') {
            return response()->json(['message' => 'Compte désactivé'], 403);
        }

        return response()->json(['token' => $user->createToken('smartchicken')->plainTextToken,'user' => $user->load('roles'),]);

    }

    public function me(Request $request){
        return $request->user()->load('roles');
    }

    public function logout(Request $request){
        $request->user()->currentAccessToken()->delete();
        return response()->noContent();
    }
}
