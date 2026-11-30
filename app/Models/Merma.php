<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Merma extends Model
{
    protected $table = 'mermas';
    protected $primaryKey = 'id_merma';
    public $timestamps = false;

    protected $fillable = ['id_movimiento', 'causa_merma', 'evidencia_url'];

    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class, 'id_movimiento', 'id_movimiento');
    }
}
