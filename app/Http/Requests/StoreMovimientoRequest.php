<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMovimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_inventario'   => 'required|integer|exists:inventario,id_inventario',
            'tipo_movimiento' => 'required|in:Entrada,Salida,entrada,salida',
            'cantidad'        => 'required|numeric|min:0.01',
            'motivo'          => 'required|string|min:3|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'id_inventario.required'   => 'Debe indicar el producto de inventario.',
            'id_inventario.exists'     => 'El producto seleccionado no existe.',
            'tipo_movimiento.required' => 'El tipo de movimiento (Entrada o Salida) es obligatorio.',
            'cantidad.min'             => 'La cantidad debe ser mayor a 0.',
            'motivo.required'          => 'Debe especificar el motivo del movimiento.',
        ];
    }
}
