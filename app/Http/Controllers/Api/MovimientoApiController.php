<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMovimientoRequest;
use App\Models\Movimiento;
use App\Services\MovimientoInventarioService;
use Illuminate\Http\JsonResponse;
use Throwable;

class MovimientoApiController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Movimiento::with(['inventario', 'usuario'])
                ->latest('id_movimiento')
                ->take(50)
                ->get(),
        ]);
    }

    public function store(StoreMovimientoRequest $request, MovimientoInventarioService $servicio): JsonResponse
    {
        try {
            $datos = $request->validated();
            $tipo = ucfirst(strtolower($datos['tipo_movimiento']));

            $movimiento = $servicio->registrarMovimiento(
                idInventario: (int) $datos['id_inventario'],
                tipo: $tipo,
                cantidad: (float) $datos['cantidad'],
                motivo: $datos['motivo'],
                idUsuario: $request->user()?->id_usuario ?? 1
            );

            return response()->json([
                'message' => 'Movimiento de Kardex registrado correctamente.',
                'data'    => $movimiento,
            ], 201);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
