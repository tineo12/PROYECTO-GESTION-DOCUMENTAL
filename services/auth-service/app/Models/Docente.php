<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Docente extends Model
{
    protected $table = 'docentes';
    protected $primaryKey = 'docente_id';

    protected $fillable = [
        'usuario_id',
        'codigo_docente',
        'especialidad',
        'grado_academico',
        'fecha_ingreso',
        'tipo_contrato',
        'carga_horaria_semanal',
        'categoria',
        'activo'
    ];

    protected $casts = [
        'fecha_ingreso' => 'date',
        'carga_horaria_semanal' => 'integer',
        'activo' => 'boolean'
    ];

    public $timestamps = false;

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id', 'usuario_id');
    }
}
