<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventario extends Model
{
    protected $table = 'inventario';
    protected $primaryKey = 'id_inventario';
    public $timestamps = false;

    protected $fillable = [
        'id_registro_lote',
        'codigo_producto',
        'nombre_producto',
        'tipo_cafe', // Pergamino, Verde, Tostado, Molido
        'unidad_medida',
        'stock_actual',
        'stock_gramos',
    ];

    protected $casts = [
        'stock_actual' => 'decimal:2',
        'stock_gramos' => 'integer',
    ];

    public function lote(): BelongsTo
    {
        return $this->belongsTo(RegistroLote::class, 'id_registro_lote', 'id_registro_lote');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'id_inventario', 'id_inventario');
    }

    public function controlesStock(): HasMany
    {
        return $this->hasMany(ControlStock::class, 'id_inventario', 'id_inventario');
    }
}
