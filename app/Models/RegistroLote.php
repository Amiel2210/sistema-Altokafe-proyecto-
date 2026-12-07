<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegistroLote extends Model
{
    protected $table = 'registro_lotes';
    protected $primaryKey = 'id_registro_lote';
    public $timestamps = false;

    protected $fillable = [
        'codigo_lote',
        'nombre_cafe',
        'variedad',
        'tipo_proceso',
        'altitud',
        'estado_entrega',
        'porcentaje_humedad',
        'perfil_tostado',
        'id_proveedor',
        'id_catador',
        'fecha_registro',
        'puntaje',
        'estado_catacion',
        'precio_compra',
        'precio_por_kg',
        'observaciones',
        'notas_sensoriales',
        'nota_aroma',
        'nota_acidez_dulzor',
        'nota_cuerpo',
        'nota_retrogusto_balance',
        'atributos_rueda',
        'peso_inicial_gramos',
    ];

    protected $casts = [
        'fecha_registro' => 'datetime',
        'estado_catacion' => 'boolean',
        'atributos_rueda' => 'array',
        'puntaje' => 'decimal:2',
        'precio_compra' => 'decimal:2',
        'precio_por_kg' => 'decimal:2',
    ];

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    public function catador(): BelongsTo
    {
        return $this->belongsTo(Catador::class, 'id_catador', 'id_catador');
    }

    public function inventarios(): HasMany
    {
        return $this->hasMany(Inventario::class, 'id_registro_lote', 'id_registro_lote');
    }

    public function transformaciones(): HasMany
    {
        return $this->hasMany(TransformacionCafe::class, 'id_registro_lote', 'id_registro_lote');
    }
}
