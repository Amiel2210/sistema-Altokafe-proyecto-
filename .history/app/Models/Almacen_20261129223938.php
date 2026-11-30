<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Almacen extends Model
{
    protected $table = 'almacenes';
    protected $primaryKey = 'id_almacen';
    public $timestamps = false;

    protected $fillable = ['nombre_almacen', 'capacidad', 'ubicacion'];

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'id_almacen', 'id_almacen');
    }

    public function controlesStock(): HasMany
    {
        return $this->hasMany(ControlStock::class, 'id_almacen', 'id_almacen');
    }
}
