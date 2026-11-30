<?php

namespace App\Services;

use App\Models\Consumo;
use App\Models\Inventario;
use App\Models\Merma;
use App\Models\Movimiento;
use App\Models\TipoMovimiento;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class MovimientoStockService
{
    /**
     * Registra cualquier entrada, consumo o merma actualizando inventario y Kardex atómicamente.
     */
    public function registrar(array $datos): Movimiento
    {
        $cantidad = (float) ($datos['cantidad'] ?? 0);

        if ($cantidad <= 0) {
            throw new InvalidArgumentException('La cantidad del movimiento debe ser mayor a cero.');
        }

        return DB::transaction(function () use ($datos, $cantidad) {
            $tipo = TipoMovimiento::findOrFail($datos['tipo_movimiento_id']);

            // Bloquea el registro de inventario para evitar condiciones de carrera
            $inventario = Inventario::where('registro_lote_id', $datos['registro_lote_id'])
                ->where('almacen_id', $datos['almacen_id'])
                ->lockForUpdate()
                ->first();

            if (! $inventario) {
                $inventario = Inventario::create([
                    'registro_lote_id' => $datos['registro_lote_id'],
                    'almacen_id'       => $datos['almacen_id'],
                    'cantidad_actual'  => 0,
                ]);
                $inventario->refresh();
            }

            $esEntrada = $this->esMovimientoDeEntrada($tipo);

            if (! $esEntrada && $inventario->cantidad_actual < $cantidad) {
                throw new RuntimeException(
                    "Stock insuficiente en el almacén. Disponible: {$inventario->cantidad_actual} kg."
                );
            }

            $nuevoSaldo = $esEntrada
                ? $inventario->cantidad_actual + $cantidad
                : $inventario->cantidad_actual - $cantidad;

            $inventario->update(['cantidad_actual' => $nuevoSaldo]);

            $movimiento = Movimiento::create([
                'registro_lote_id'   => $datos['registro_lote_id'],
                'almacen_id'         => $datos['almacen_id'],
                'tipo_movimiento_id' => $tipo->id,
                'usuario_id'         => $datos['usuario_id'],
                'cantidad'           => $cantidad,
                'fecha_movimiento'   => $datos['fecha_movimiento'] ?? now(),
                'observacion'        => $datos['observacion'] ?? null,
            ]);

            // Sincroniza tablas satélite según el subtipo operativo
            if (($datos['subtipo'] ?? null) === 'consumo') {
                Consumo::create([
                    'movimiento_id'    => $movimiento->id,
                    'registro_lote_id' => $datos['registro_lote_id'],
                    'cantidad'         => $cantidad,
                    'area_destino'     => $datos['area_destino'] ?? 'Barra Principal',
                    'fecha'            => now(),
                ]);
            }

            if (($datos['subtipo'] ?? null) === 'merma') {
                Merma::create([
                    'movimiento_id'    => $movimiento->id,
                    'registro_lote_id' => $datos['registro_lote_id'],
                    'cantidad'         => $cantidad,
                    'motivo'           => $datos['motivo'] ?? 'Merma operativa / tueste',
                    'fecha'            => now(),
                ]);
            }

            return $movimiento;
        });
    }

    private function esMovimientoDeEntrada(TipoMovimiento $tipo): bool
    {
        $nombre = mb_strtolower($tipo->nombre ?? $tipo->tipo ?? '');

        return str_contains($nombre, 'entrada') || str_contains($nombre, 'ingreso');
    }
}
