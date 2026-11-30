<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo_lote' => ['required', 'string', 'max:50', 'unique:registro_lotes,codigo_lote'],
            'id_proveedor' => ['required', 'integer', 'exists:proveedores,id_proveedor'],
            'id_catador' => ['nullable', 'integer', 'exists:catadores,id_catador'],
            'puntaje' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'observaciones' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo_lote.required' => 'El código de lote es obligatorio.',
            'codigo_lote.unique' => 'Este código de lote ya existe en Altokafe (R11).',
            'id_proveedor.required' => 'Debes seleccionar una finca o proveedor registrado (R5).',
            'id_proveedor.exists' => 'El proveedor seleccionado no existe.',
            'puntaje.numeric' => 'El puntaje de catación debe ser un número válido.',
        ];
    }
}
