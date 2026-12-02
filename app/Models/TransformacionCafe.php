<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransformacionCafe extends Model
{
    protected $table = 'transformaciones_cafe';
    protected $primaryKey = 'id_transformacion';
    public $timestamps = false;

    protected $fillable = [
        'id_registro_lote',
        'id_usuario',
        'etapa',
        'peso_entrada_gramos',
        'peso_salida_gramos',
        'merma_gramos',
        'porcentaje_merma',
        'porcentaje_humedad',
        'alerta_merma',
        'mensaje_alerta',
        'observaciones',
        'fecha_proceso',
    ];

    protected function casts(): array
    {
        return [
            'alerta_merma' => 'boolean',
            'fecha_proceso' => 'datetime',
        ];
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(RegistroLote::class, 'id_registro_lote', 'id_registro_lote');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    /**
     * Evalúa si la merma está dentro de los rangos de especialidad de Altokafe:
     * - Pilado (Pergamino -> Verde): 15.00% a 21.00%
     * - Tueste Medio (Verde -> Tostado): 15.00% a 16.00%
     */
    public static function evaluarMerma(string $etapa, int $entradaGramos, int $salidaGramos): array
    {
        $mermaGramos = max(0, $entradaGramos - $salidaGramos);
        $porcentaje = $entradaGramos > 0 ? round(($mermaGramos / $entradaGramos) * 100, 2) : 0;

        [$min, $max] = $etapa === 'Pilado' ? [15.00, 21.00] : [15.00, 16.00];

        $fueraDeRango = $porcentaje < $min || $porcentaje > $max;
        $mensaje = null;

        if ($fueraDeRango) {
            $tipoDesvio = $porcentaje < $min ? 'inferior al mínimo' : 'superior al máximo';
            $mensaje = "ALERTA DE MERMA ({$etapa}): {$porcentaje}% es {$tipoDesvio} permitido ({$min}% - {$max}%).";
        }

        return [
            'merma_gramos'     => $mermaGramos,
            'porcentaje_merma' => $porcentaje,
            'alerta_merma'     => $fueraDeRango,
            'mensaje_alerta'   => $mensaje,
        ];
    }
}
