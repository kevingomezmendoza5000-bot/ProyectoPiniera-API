<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EtapaProductivaController;
use App\Http\Controllers\Api\FincaController;
use App\Http\Controllers\Api\LoteController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\SeccionController;
use App\Http\Controllers\Api\SeccionEtapaController;
use App\Http\Controllers\Api\UnidadProductivaController;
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

    // RF-05: Etapas, unidades e historial - Consultas
    Route::get('etapas-productivas', [EtapaProductivaController::class, 'index']);
    Route::get('etapas-productivas/{etapa}/secciones', [EtapaProductivaController::class, 'secciones']);

    Route::get('unidades-productivas/{unidad}/historial', [UnidadProductivaController::class, 'historial']);
    Route::get('unidades-productivas/{unidad}/etapa-actual', [UnidadProductivaController::class, 'etapaActual']);

    Route::get('secciones/{seccion}/etapa-actual', [SeccionEtapaController::class, 'etapaActual']);
    Route::get('secciones/{seccion}/historial', [SeccionEtapaController::class, 'historial']);

    // RF-06: Reportes
    Route::get('reportes/areas-por-finca', [ReporteController::class, 'areasPorFinca']);
    Route::get('reportes/produccion-por-etapa', [ReporteController::class, 'produccionPorEtapa']);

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

        // RF-05: Etapas y unidades productivas
        Route::post('etapas-productivas', [EtapaProductivaController::class, 'store']);
        Route::match(['put', 'patch'], 'etapas-productivas/{etapa}', [EtapaProductivaController::class, 'update']);

        Route::post('unidades-productivas', [UnidadProductivaController::class, 'store']);
        Route::patch('unidades-productivas/{unidad}/etapa', [UnidadProductivaController::class, 'cambiarEtapa']);
    });

    // Eliminar: únicamente admin
    Route::middleware('rol:admin')->group(function () {
        Route::apiResource('fincas', FincaController::class)
            ->only(['destroy']);

        Route::delete('lotes/{lote}', [LoteController::class, 'destroy']);
        Route::delete('secciones/{seccion}', [SeccionController::class, 'destroy']);
    });
});
