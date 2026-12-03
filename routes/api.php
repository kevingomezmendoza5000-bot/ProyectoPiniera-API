<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FincaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Autenticación pública
Route::post('login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

// Rutas protegidas
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

    // Autenticación
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // RF-01: Fincas - Consultas
    Route::get('fincas/{finca}/lotes', [FincaController::class, 'lotes']);
    Route::get('fincas/{finca}/resumen', [FincaController::class, 'resumen']);

    Route::apiResource('fincas', FincaController::class)
        ->only(['index', 'show']);

    // Registrar y actualizar: admin y operador
    Route::middleware('rol:admin,operador')->group(function () {
        Route::apiResource('fincas', FincaController::class)
            ->only(['store', 'update']);
    });

    // Eliminar: únicamente admin
    Route::middleware('rol:admin')->group(function () {
        Route::apiResource('fincas', FincaController::class)
            ->only(['destroy']);
    });
});
