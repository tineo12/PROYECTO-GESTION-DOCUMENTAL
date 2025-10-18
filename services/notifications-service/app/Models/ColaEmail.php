<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ColaEmail extends Model
{
    protected $table = 'cola_emails';
    protected $primaryKey = 'email_id';

    protected $fillable = [
        'notificacion_id',
        'destinatario_email',
        'asunto',
        'cuerpo_html',
        'cuerpo_texto',
        'estado',
        'intentos',
        'max_intentos',
        'fecha_programado',
        'fecha_enviado',
        'error_mensaje'
    ];

    protected $casts = [
        'fecha_programado' => 'datetime',
        'fecha_enviado' => 'datetime',
        'intentos' => 'integer',
        'max_intentos' => 'integer'
    ];

    public $timestamps = false;

    public function notificacion()
    {
        return $this->belongsTo(Notificacion::class, 'notificacion_id', 'notificacion_id');
    }
}
