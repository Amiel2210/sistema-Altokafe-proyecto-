<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ControlStock extends Model
{
    protected $table = 'control_stock';
    protected $primaryKey = 'id_control';

    protected $fillable = [
        'id_inventario',
        'stock_minimo',
        'stock_maximo',
        'nivel_alerta',
        'estado',
        'observacion',
    ];

    protected $casts = [
        'stock_minimo' => 'decimal:2',
        'stock_maximo' => 'decimal:2',
    ];

    public function inventario()
    {
        return $this->belongsTo(Inventario::class, 'id_inventario', 'id_inventario');
    }
}
