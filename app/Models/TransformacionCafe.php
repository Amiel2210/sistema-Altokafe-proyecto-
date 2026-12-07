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

    protected $casts = [
        'alerta_merma' => 'boolean',
        'porcentaje_merma' => 'decimal:2',
        'fecha_proceso' => 'datetime',
    ];

    public function lote(): BelongsTo
    {
        return $this->belongsTo(RegistroLote::class, 'id_registro_lote', 'id_registro_lote');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
