<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notificacion extends Model
{
    protected $table = 'notificaciones';
    protected $primaryKey = 'notificacion_id';

    protected $fillable = [
        'usuario_id',
        'tipo_notificacion',
        'modulo_origen',
        'referencia_id',
        'titulo',
        'mensaje',
        'prioridad',
        'leida',
        'fecha_notificacion',
        'fecha_lectura',
        'expira_en',
        'accion_url'
    ];

    protected $casts = [
        'fecha_notificacion' => 'datetime',
        'fecha_lectura' => 'datetime',
        'expira_en' => 'datetime',
        'leida' => 'boolean'
    ];

    public $timestamps = false;
}
