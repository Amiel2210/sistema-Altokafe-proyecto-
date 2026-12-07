<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMovimientoApiRequest;
use App\Http\Resources\InventarioResource;
use App\Models\Inventario;
use App\Services\MovimientoInventarioService;
use Illuminate\Http\JsonResponse;

class InventarioApiController extends Controller
{
    public function index()
    {
        $items = Inventario::with(['categoria', 'almacen'])->orderByDesc('id_inventario')->get();
        return InventarioResource::collection($items);
    }

    public function show(int $id): InventarioResource
    {
        $item = Inventario::with(['categoria', 'almacen'])->findOrFail($id);
        return new InventarioResource($item);
    }

    public function registrarMovimiento(
        StoreMovimientoApiRequest $request,
        MovimientoInventarioService $service
    ): JsonResponse {
        $data = $request->validated();

        $movimiento = $service->registrar(
            (int) $data['id_inventario'],
            $data['tipo'],
            (float) $data['cantidad_kg'],
            $data['motivo'],
            $data['id_almacen'] ?? null
        );

        $inventarioActualizado = Inventario::with(['categoria', 'almacen'])
            ->find($data['id_inventario']);

        return response()->json([
            'mensaje' => 'Movimiento registrado correctamente.',
            'movimiento_id' => $movimiento->id_movimiento,
            'producto' => new InventarioResource($inventarioActualizado),
        ], 201);
    }
}
