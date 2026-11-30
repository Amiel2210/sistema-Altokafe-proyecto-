<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ControlStock extends Model
{
    protected $table = 'control_stock';

    protected $fillable = [
        'registro_lote_id',
        'almacen_id',
        'stock_minimo',
        'stock_maximo',
        'punto_reorden',
    ];

    public function lote(): BelongsTo
    {
        return $this->belongsTo(RegistroLote::class, 'registro_lote_id');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class, 'almacen_id');
    }

    public function requiereReposicion(float $cantidadActual): bool
    {
        return $cantidadActual <= (float) ($this->punto_reorden ?? $this->stock_minimo ?? 0);
    }
}
