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
        'tipo_cafe',
        'unidad_medida',
        'stock_actual',
        'stock_gramos',
        'stock_minimo',
        'stock_cafeteria',
        'stock_minimo_cafeteria',
    ];

    protected $casts = [
        'stock_actual' => 'decimal:2',
        'stock_minimo' => 'decimal:2',
        'stock_cafeteria' => 'decimal:2',
        'stock_minimo_cafeteria' => 'decimal:2',
    ];

    public function lote(): BelongsTo
    {
        return $this->belongsTo(RegistroLote::class, 'id_registro_lote', 'id_registro_lote');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'id_inventario', 'id_inventario');
    }

    public function getStockBajoAttribute(): bool
    {
        return (float) $this->stock_actual <= (float) $this->stock_minimo;
    }

    public function getStockBajoCafeteriaAttribute(): bool
    {
        return in_array($this->tipo_cafe, ['Tostado', 'Molido'])
            && (float) $this->stock_cafeteria <= (float) $this->stock_minimo_cafeteria;
    }
    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    public function almacen()
    {
        return $this->belongsTo(Almacen::class, 'id_almacen', 'id_almacen');
    }
}
