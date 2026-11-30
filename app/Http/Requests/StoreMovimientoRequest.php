<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMovimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'registro_lote_id'   => ['required', 'integer', 'exists:registro_lotes,id'],
            'almacen_id'         => ['required', 'integer', 'exists:almacenes,id'],
            'tipo_movimiento_id' => ['required', 'integer', 'exists:tipo_movimientos,id'],
            'cantidad'           => ['required', 'numeric', 'min:0.01'],
            'subtipo'            => ['nullable', 'in:entrada,consumo,merma'],
            'area_destino'       => ['required_if:subtipo,consumo', 'nullable', 'string', 'max:100'],
            'motivo'             => ['required_if:subtipo,merma', 'nullable', 'string', 'max:255'],
            'observacion'        => ['nullable', 'string', 'max:500'],
        ];
    }
}
