<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionNotificacion extends Model
{
    protected $table = 'configuracion_notificaciones';
    protected $primaryKey = 'config_id';

    protected $fillable = [
        'usuario_id',
        'notificar_documentos',
        'notificar_tramites',
        'notificar_pagos',
        'notificar_asistencias',
        'canal_preferido',
        'horario_no_molestar_inicio',
        'horario_no_molestar_fin',
        'frecuencia_resumen',
        'fecha_actualizacion'
    ];

    protected $casts = [
        'notificar_documentos' => 'boolean',
        'notificar_tramites' => 'boolean',
        'notificar_pagos' => 'boolean',
        'notificar_asistencias' => 'boolean',
        'fecha_actualizacion' => 'datetime'
    ];

    public $timestamps = false;
}
