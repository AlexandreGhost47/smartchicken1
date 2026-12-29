<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlocController;
use App\Http\Controllers\VaccinController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\CommandeController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/ping', fn () => response()->json(['message' => 'pong']));

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::apiResource('blocs', BlocController::class)->only(['index', 'show']);
    Route::apiResource('blocs', BlocController::class)->only(['store', 'update', 'destroy'])->middleware('permission:blocs.gerer');

    Route::apiResource('vaccins', VaccinController::class)->only(['index','show']);
    Route::apiResource('vaccins', VaccinController::class)->only(['store', 'update', 'destroy'])->middleware('permission:vaccins.gerer');
    Route::post('blocs/{bloc}/vaccins', [BlocController::class, 'administrer'])->middleware('permission:vaccins.gerer');
    Route::delete('blocs/{bloc}/vaccins/{vaccin}', [BlocController::class,'retirerVaccin'])->middleware('permission:vaccins.gerer');

    Route::apiResource('produits', ProduitController::class)->only(['index','show']);
    Route::apiResource('produits', ProduitController::class)->only(['store', 'update', 'destroy'])->middleware('permission:produits.gerer');

    Route::apiResource('commandes', CommandeController::class);
});
