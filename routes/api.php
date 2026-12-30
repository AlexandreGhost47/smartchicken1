<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlocController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\JwtAuthController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VaccinController;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['message' => 'pong']));

Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::prefix('jwt')->group(function (): void {
    Route::post('/login', [JwtAuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/refresh', [JwtAuthController::class, 'refresh']);

    Route::middleware(['auth:api', 'active'])->group(function (): void {
        Route::get('/me', [JwtAuthController::class, 'me']);
        Route::post('/logout', [JwtAuthController::class, 'logout']);
    });
});

Route::get('/user', fn (Request $request) => $request->user())
    ->middleware(['auth:sanctum,api', 'active']);

Route::apiResource('produits', ProduitController::class)->only(['index', 'show']);

Route::middleware(['auth:sanctum,api', 'active'])->group(function (): void {
    Route::get('/roles', fn () => Role::query()->with('permissions')->get())
        ->middleware('permission:users.gerer');

    Route::apiResource('users', UserController::class)
        ->middleware('permission:users.gerer');

    Route::apiResource('blocs', BlocController::class)->only(['index', 'show']);
    Route::apiResource('blocs', BlocController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware('permission:blocs.gerer');

    Route::apiResource('vaccins', VaccinController::class)->only(['index', 'show']);
    Route::apiResource('vaccins', VaccinController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware('permission:vaccins.gerer');
    Route::post('/blocs/{bloc}/vaccins', [BlocController::class, 'administrer'])
        ->middleware('permission:vaccins.gerer');
    Route::delete('/blocs/{bloc}/vaccins/{vaccin}', [BlocController::class, 'retirerVaccin'])
        ->middleware('permission:vaccins.gerer');

    Route::apiResource('produits', ProduitController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware('permission:produits.gerer');

    Route::apiResource('commandes', CommandeController::class)
        ->only(['index', 'store', 'show', 'destroy']);
    Route::patch('/commandes/{commande}/statut', [CommandeController::class, 'update'])
        ->middleware('permission:commandes.gerer');
});

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::get('/me', [AuthController::class, 'me'])->middleware(['auth:sanctum', 'active']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware(['auth:sanctum', 'active']);
