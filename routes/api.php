<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FincaController;
use App\Http\Controllers\Api\LoteController;
use App\Http\Controllers\Api\SeccionController;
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

    // RF-02: Lotes - Consultas
    Route::get('lotes', [LoteController::class, 'index']);
    Route::get('lotes/{lote}', [LoteController::class, 'show']);
    Route::get('lotes/{lote}/secciones', [LoteController::class, 'secciones']);

    // RF-03: Secciones - Consultas
    Route::get('secciones', [SeccionController::class, 'index']);
    Route::get('secciones/{seccion}', [SeccionController::class, 'show']);

    // RF-04: Gestión de áreas - Consultas
    Route::get('secciones/{seccion}/areas', [SeccionController::class, 'areas']);
    Route::get('lotes/{lote}/resumen', [LoteController::class, 'resumen']);

    // Registrar y actualizar: admin y operador
    Route::middleware('rol:admin,operador')->group(function () {
        Route::apiResource('fincas', FincaController::class)
            ->only(['store', 'update']);

        Route::post('fincas/{finca}/lotes', [LoteController::class, 'store']);
        Route::match(['put', 'patch'], 'lotes/{lote}', [LoteController::class, 'update']);

        Route::post('secciones', [SeccionController::class, 'store']);
        Route::match(['put', 'patch'], 'secciones/{seccion}', [SeccionController::class, 'update']);

        // RF-04: Actualización de áreas
        Route::patch('secciones/{seccion}/areas', [SeccionController::class, 'actualizarAreas']);
    });

    // Eliminar: únicamente admin
    Route::middleware('rol:admin')->group(function () {
        Route::apiResource('fincas', FincaController::class)
            ->only(['destroy']);

        Route::delete('lotes/{lote}', [LoteController::class, 'destroy']);
        Route::delete('secciones/{seccion}', [SeccionController::class, 'destroy']);
    });
});
