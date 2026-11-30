<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoMovimiento extends Model
{
    protected $table = 'tipo_movimientos';
    protected $primaryKey = 'id_tipo_movimiento';
    public $timestamps = false;

    protected $fillable = ['descripcion', 'factor'];

    protected $casts = [
        'factor' => 'integer',
    ];

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'id_tipo_movimiento', 'id_tipo_movimiento');
    }
}
