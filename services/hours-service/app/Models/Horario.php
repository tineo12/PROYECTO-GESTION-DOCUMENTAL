<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Horario extends Model
{
    protected $table = 'horarios';
    protected $primaryKey = 'horario_id';

    protected $fillable = [
        'usuario_id',
        'curso_nombre',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
        'aula',
        'activo',
        'fecha_inicio',
        'fecha_fin'
    ];

    protected $casts = [
        'activo' => 'boolean',
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date'
    ];

    public function asistencias()
    {
        return $this->hasMany(Asistencia::class, 'horario_id', 'horario_id');
    }
}
