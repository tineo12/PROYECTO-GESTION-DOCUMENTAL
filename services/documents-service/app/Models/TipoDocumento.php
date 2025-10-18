<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoDocumento extends Model
{
    protected $table = 'tipos_documento';
    protected $primaryKey = 'tipo_documento_id';

    protected $fillable = [
        'nombre_tipo',
        'categoria',
        'requiere_confidencialidad',
        'requiere_aprobacion_rrhh',
        'genera_automaticamente',
        'tiempo_retencion',
        'descripcion',
        'activo'
    ];

    protected $casts = [
        'requiere_confidencialidad' => 'boolean',
        'requiere_aprobacion_rrhh' => 'boolean',
        'genera_automaticamente' => 'boolean',
        'activo' => 'boolean'
    ];

    public $timestamps = false;
}
