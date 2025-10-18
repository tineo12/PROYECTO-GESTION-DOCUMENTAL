<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoTramite extends Model
{
    protected $table = 'estados_tramite';
    protected $primaryKey = 'estado_id';

    protected $fillable = [
        'nombre_estado',
        'porcentaje_avance',
        'descripcion',
        'orden',
        'color_badge',
        'activo'
    ];

    protected $casts = [
        'porcentaje_avance' => 'integer',
        'orden' => 'integer',
        'activo' => 'boolean'
    ];

    public $timestamps = false;
}
