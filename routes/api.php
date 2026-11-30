<?php

use App\Http\Controllers\Api\LoteApiController;
use App\Http\Controllers\Api\MovimientoApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/lotes', [LoteApiController::class, 'index']);
    Route::post('/lotes', [LoteApiController::class, 'store']);
    Route::post('/movimientos', [MovimientoApiController::class, 'store']);
});
