<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SesionUsuario extends Model
{
    protected $table = 'sesiones_usuario';
    protected $primaryKey = 'sesion_id';

    protected $fillable = [
        'usuario_id',
        'token_sesion',
        'ip_address',
        'user_agent',
        'fecha_inicio',
        'fecha_expiracion',
        'activa',
        'ultima_actividad'
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_expiracion' => 'datetime',
        'ultima_actividad' => 'datetime',
        'activa' => 'boolean'
    ];

    public $timestamps = false;

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id', 'usuario_id');
    }
}
