<?php

use App\Http\Controllers\Api\InventarioApiController;
use App\Http\Controllers\Api\LoteApiController;
use App\Http\Controllers\Api\MovimientoApiController;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::post('/login', function (Request $request) {
    $request->validate([
        'email'    => 'required|email',
        'password' => 'required',
    ]);

    $usuario = Usuario::where('email', $request->email)->first();

    if (! $usuario || ! Hash::check($request->password, $usuario->password)) {
        return response()->json(['message' => 'Credenciales inválidas'], 401);
    }

    return response()->json([
        'token' => $usuario->createToken('altokafe-api')->plainTextToken,
    ]);
});

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::apiResource('lotes', LoteApiController::class)->only(['index', 'store', 'show']);
    Route::apiResource('movimientos', MovimientoApiController::class)->only(['index', 'store']);

    // Nuevos endpoints con FormRequest, Resource y Service sin stock negativo
    Route::get('inventario', [InventarioApiController::class, 'index']);
    Route::get('inventario/{id}', [InventarioApiController::class, 'show']);
    Route::post('inventario/movimiento', [InventarioApiController::class, 'registrarMovimiento']);
});
