<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_inventario,
            'codigo' => $this->codigo_producto,
            'nombre' => $this->nombre_producto,
            'estado_cafe' => $this->tipo_cafe,
            'categoria' => $this->categoria?->nombre,
            'almacen' => $this->almacen?->nombre ?? $this->almacen?->nombre_almacen,
            'stock_kg' => (float) $this->stock_actual,
            'stock_minimo_kg' => (float) $this->stock_minimo,
            'requiere_reposicion' => (float) $this->stock_actual <= (float) $this->stock_minimo,
        ];
    }
}
