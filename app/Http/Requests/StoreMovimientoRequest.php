<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMovimientoApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_inventario' => ['required', 'integer', 'exists:inventarios,id_inventario'],
            'tipo' => ['required', 'in:entrada,salida'],
            'cantidad_kg' => ['required', 'numeric', 'min:0.1'],
            'motivo' => ['required', 'string', 'max:255'],
            'id_almacen' => ['nullable', 'integer', 'exists:almacenes,id_almacen'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_inventario.required' => 'El identificador del producto en inventario es obligatorio.',
            'id_inventario.exists' => 'El producto indicado no existe.',
            'tipo.in' => 'El tipo de movimiento debe ser entrada o salida.',
            'cantidad_kg.min' => 'La cantidad debe ser mayor o igual a 0.1 kg.',
            'motivo.required' => 'El motivo del movimiento es obligatorio.',
        ];
    }
}
