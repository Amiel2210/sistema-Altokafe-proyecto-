<?php

namespace App\Services;

use App\Models\Inventario;
use App\Models\Merma;
use App\Models\Movimiento;
use App\Models\RegistroLote;
use App\Models\TipoMovimiento;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MovimientoStockService
{
    public function registrar(array $datos): Movimiento
    {
        return DB::transaction(function () use ($datos) {
            // R3: Usuario debe existir y estar activo
            $usuario = Usuario::findOrFail($datos['id_usuario']);
            if (!$usuario->activo) {
                throw ValidationException::withMessages([
                    'id_usuario' => 'El usuario está inactivo y no puede registrar movimientos (R3).',
                ]);
            }

            // Bloqueo pesimista para consistencia en concurrencia
            $inventario = Inventario::lockForUpdate()->findOrFail($datos['id_inventario']);
            $tipo = TipoMovimiento::findOrFail($datos['id_tipo_movimiento']);

            // R22: Café verde o tostado exige trazabilidad de lote
            if (in_array($inventario->tipo_cafe, ['Verde', 'Tostado'], true)) {
                if (empty($datos['id_registro_lote'])) {
                    throw ValidationException::withMessages([
                        'id_registro_lote' => 'Los movimientos de café Verde o Tostado requieren un lote de origen (R22).',
                    ]);
                }

                // R9: Solo lotes catados con puntaje >= 80 pasan a inventario
                $lote = RegistroLote::findOrFail($datos['id_registro_lote']);
                if (!$lote->estado_catacion || (float) $lote->puntaje < 80.0) {
                    throw ValidationException::withMessages([
                        'id_registro_lote' => 'El lote debe estar catado y tener un puntaje mínimo de 80 puntos (R9).',
                    ]);
                }
            }

            // R19 y R20: El factor decide si suma (+1) o resta (-1)
            $cantidad = (float) $datos['cantidad'];
            $delta = $cantidad * $tipo->factor;
            $nuevoStock = (float) $inventario->stock_actual + $delta;

            if ($nuevoStock < 0) {
                throw ValidationException::withMessages([
                    'cantidad' => "Stock insuficiente. Disponible: {$inventario->stock_actual} {$inventario->unidad_medida}.",
                ]);
            }

            // R23, R29, R30: Reglas de Merma
            $esMerma = str_contains(strtolower($tipo->descripcion), 'merma');
            if ($esMerma) {
                if (empty($datos['causa_merma'])) {
                    throw ValidationException::withMessages([
                        'causa_merma' => 'Toda merma debe registrar una causa definida (R23/R29).',
                    ]);
                }
                if ($cantidad >= 5 && empty($datos['evidencia_url'])) {
                    throw ValidationException::withMessages([
                        'evidencia_url' => 'Para mermas grandes (>= 5 unidades) es obligatorio adjuntar evidencia (R30).',
                    ]);
                }
            }

            // Registrar movimiento
            $movimiento = Movimiento::create([
                'id_inventario' => $inventario->id_inventario,
                'id_almacen' => $datos['id_almacen'],
                'id_usuario' => $usuario->id_usuario,
                'id_tipo_movimiento' => $tipo->id_tipo_movimiento,
                'id_registro_lote' => $datos['id_registro_lote'] ?? null,
                'cantidad' => $cantidad,
                'motivo_observacion' => $datos['motivo_observacion'] ?? null,
            ]);

            // Actualizar stock automáticamente (R19)
            $inventario->stock_actual = $nuevoStock;
            $inventario->save();

            // Si es merma, crear el registro vinculado 1:1 (R23)
            if ($esMerma) {
                Merma::create([
                    'id_movimiento' => $movimiento->id_movimiento,
                    'causa_merma' => $datos['causa_merma'],
                    'evidencia_url' => $datos['evidencia_url'] ?? null,
                ]);
            }

            return $movimiento->load(['inventario', 'almacen', 'usuario', 'tipoMovimiento', 'lote', 'merma']);
        });
    }
}php artisan make:request StoreLoteRequest
php artisan make:resource RegistroLoteResource
php artisan make:controller Api/LoteApiController
php artisan make:controller Api/MovimientoApiController
