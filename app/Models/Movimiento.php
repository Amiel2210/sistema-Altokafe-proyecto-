<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Movimiento extends Model
{
    protected $table = 'movimientos';
    protected $primaryKey = 'id_movimiento';
    public $timestamps = true;

    protected $fillable = [
        'id_inventario',
        'id_usuario',
        'tipo_movimiento',
        'cantidad',
        'motivo',
        'fecha_movimiento',
    ];

    protected $casts = [
        'cantidad'         => 'decimal:2',
        'fecha_movimiento' => 'datetime',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Movimiento $movimiento) {
            if (Schema::hasColumn('movimientos', 'fecha_movimiento') && empty($movimiento->fecha_movimiento)) {
                $movimiento->fecha_movimiento = now();
            }
            if (Schema::hasColumn('movimientos', 'created_at') && empty($movimiento->created_at)) {
                $movimiento->created_at = now();
            }
        });
    }

    public function getFechaKardexAttribute(): string
    {
        $fecha = $this->fecha_movimiento ?? $this->created_at;
        return $fecha ? $fecha->format('d/m/Y H:i') : now()->format('d/m/Y H:i');
    }

    public function inventario()
    {
        return $this->belongsTo(Inventario::class, 'id_inventario', 'id_inventario');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
