<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MovimientoStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MovimientoApiController extends Controller
{
    public function store(Request $request, MovimientoStockService $servicio): JsonResponse
    {
        $datos = $request->validate([
            'id_inventario' => ['required', 'integer', 'exists:inventario,id_inventario'],
            'id_almacen' => ['required', 'integer', 'exists:almacenes,id_almacen'],
            'id_usuario' => ['required', 'integer', 'exists:usuarios,id_usuario'],
            'id_tipo_movimiento' => ['required', 'integer', 'exists:tipo_movimientos,id_tipo_movimiento'],
            'id_registro_lote' => ['nullable', 'integer', 'exists:registro_lotes,id_registro_lote'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'motivo_observacion' => ['nullable', 'string'],
            'causa_merma' => ['nullable', 'in:Error de tueste,Deterioro,Muestra,Otro'],
            'evidencia_url' => ['nullable', 'string', 'max:255'],
        ]);

        $movimiento = $servicio->registrar($datos);

        return response()->json([
            'mensaje' => 'Movimiento registrado correctamente.',
            'data' => $movimiento,
        ], 201);
    }
}
