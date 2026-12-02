<?php

use App\Http\Controllers\Api\FincaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// RF-01: Fincas
Route::get('fincas/{finca}/lotes', [FincaController::class, 'lotes']);
Route::get('fincas/{finca}/resumen', [FincaController::class, 'resumen']);
Route::apiResource('fincas', FincaController::class);
