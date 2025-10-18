<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bonificacion extends Model
{
    protected $connection = 'payments';
    protected $table = 'bonificaciones';
    protected $primaryKey = 'bonificacion_id';

    protected $fillable = [
        'docente_id',
        'tipo_bono',
        'monto',
        'fecha_asignacion',
        'periodo_aplicacion',
        'descripcion',
        'activo'
    ];

    protected $casts = [
        'monto' => 'float',
        'fecha_asignacion' => 'date',
        'activo' => 'boolean'
    ];
}
