<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    protected $table = 'usuarios';
    protected $primaryKey = 'id_usuario';
    public $timestamps = false;

    protected $fillable = ['nombre', 'email', 'password', 'rol', 'activo'];
    protected $hidden = ['password'];

    protected $casts = [
        'activo' => 'boolean',
        'password' => 'hashed',
    ];

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'id_usuario', 'id_usuario');
    }

    public function configuracionesStock(): HasMany
    {
        return $this->hasMany(ControlStock::class, 'id_usuario_configura', 'id_usuario');
    }
}
