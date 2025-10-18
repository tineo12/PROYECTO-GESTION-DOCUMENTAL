<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asistencia extends Model
{
    protected $table = 'asistencias';
    protected $primaryKey = 'asistencia_id';

    protected $fillable = [
        'usuario_id',
        'horario_id',
        'fecha',
        'hora_entrada',
        'hora_salida',
        'horas_trabajadas',
        'estado',
        'observaciones'
    ];

    protected $casts = [
        'fecha' => 'date',
        'horas_trabajadas' => 'float'
    ];

    public function horario()
    {
        return $this->belongsTo(Horario::class, 'horario_id', 'horario_id');
    }
}
