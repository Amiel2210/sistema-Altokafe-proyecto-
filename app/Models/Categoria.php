<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'categorias';
    protected $primaryKey = 'id_categoria';

    protected $fillable = ['nombre', 'descripcion', 'activo'];

    public function inventarios(): HasMany
    {
        return $this->hasMany(Inventario::class, 'id_categoria', 'id_categoria');
    }
}
