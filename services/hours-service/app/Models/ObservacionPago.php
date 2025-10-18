<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ObservacionPago extends Model
{
    protected $connection = 'payments';
    protected $table = 'observaciones_pago';
    protected $primaryKey = 'observacion_id';

    protected $fillable = [
        'pago_id',
        'docente_id',
        'tipo_reclamo',
        'fecha_observacion',
        'descripcion',
        'estado',
        'respuesta_contabilidad',
        'fecha_respuesta',
        'usuario_revisor_id'
    ];

    protected $casts = [
        'fecha_observacion' => 'datetime',
        'fecha_respuesta' => 'datetime'
    ];
}
