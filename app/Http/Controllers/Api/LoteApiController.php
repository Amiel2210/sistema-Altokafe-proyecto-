<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoteRequest;
use App\Http\Resources\RegistroLoteResource;
use App\Models\Catador;
use App\Models\RegistroLote;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class LoteApiController extends Controller
{
    public function index()
    {
        // Eager Loading evita el problema N+1
        $lotes = RegistroLote::with(['proveedor', 'catador'])
            ->orderBy('fecha_registro', 'asc') // R14: FIFO para tueste
            ->get();

        return RegistroLoteResource::collection($lotes);
    }

    public function store(StoreLoteRequest $request): JsonResponse
    {
        $datos['usuario_id'] = $request->user()->id;
        $estadoCatacion = false;

        // R7, R8, R10: Solo se marca catado si hay catador certificado y puntaje
        if (!empty($datos['puntaje'])) {
            if (empty($datos['id_catador'])) {
                throw ValidationException::withMessages([
                    'id_catador' => 'Para registrar puntaje debes asignar un catador (R7).',
                ]);
            }
            $catador = Catador::findOrFail($datos['id_catador']);
            if (empty($catador->certificacion_grado)) {
                throw ValidationException::withMessages([
                    'id_catador' => 'Solo un catador con certificación registrada puede evaluar un lote (R8).',
                ]);
            }
            $estadoCatacion = true;
        }

        $lote = RegistroLote::create([
            ...$datos,
            'estado_catacion' => $estadoCatacion,
        ])->load(['proveedor', 'catador']);

        return (new RegistroLoteResource($lote))
            ->response()
            ->setStatusCode(201);
    }
}
