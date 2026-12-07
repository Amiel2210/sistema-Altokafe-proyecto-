<?php

namespace App\Services;

use App\Models\Almacen;
use App\Models\Inventario;
use App\Models\Movimiento;
use App\Models\TipoMovimiento;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MovimientoInventarioService
{
    public function registrar(
        int $idInventario,
        string $tipo,
        float $cantidadKg,
        string $motivo,
        ?int $idAlmacen = null,
        ?int $idUsuario = null
    ): Movimiento {
        if ($cantidadKg <= 0) {
            throw ValidationException::withMessages([
                'cantidad_movimiento' => 'La cantidad debe ser mayor a 0 kg.',
            ]);
        }

        return DB::transaction(function () use ($idInventario, $tipo, $cantidadKg, $motivo, $idAlmacen, $idUsuario) {
            $inventario = Inventario::where('id_inventario', $idInventario)
                ->lockForUpdate()
                ->firstOrFail();

            $esSalida = strtolower($tipo) === 'salida';
            $stockActual = (float) $inventario->stock_actual;

            if ($esSalida && $stockActual < $cantidadKg) {
                throw ValidationException::withMessages([
                    'cantidad_movimiento' => "Stock insuficiente en {$inventario->nombre_producto}. Disponible: " . number_format($stockActual, 2) . " kg.",
                ]);
            }

            $nuevoStock = $esSalida
                ? round($stockActual - $cantidadKg, 2)
                : round($stockActual + $cantidadKg, 2);

            $gramosMovimiento = (int) round($cantidadKg * 1000);
            $nuevosGramos = (int) round($nuevoStock * 1000);

            $inventario->update([
                'stock_actual' => $nuevoStock,
                'stock_gramos' => max(0, $nuevosGramos),
            ]);

            $tipoMov = TipoMovimiento::firstOrCreate(
                ['descripcion' => $esSalida ? 'Salida de Almacén' : 'Entrada a Almacén'],
                ['factor' => $esSalida ? -1 : 1]
            );

            $almacenId = $idAlmacen ?: $inventario->id_almacen ?: Almacen::value('id_almacen');

            return Movimiento::create([
                'id_inventario' => $inventario->id_inventario,
                'id_almacen' => $almacenId,
                'id_usuario' => $idUsuario,
                'id_tipo_movimiento' => $tipoMov->id_tipo_movimiento,
                'id_registro_lote' => $inventario->id_registro_lote,
                'cantidad' => $cantidadKg,
                'cantidad_gramos' => $gramosMovimiento,
                'motivo_observacion' => $motivo,
            ]);
        });
    }
}
