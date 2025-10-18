<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoTramite extends Model
{
    protected $table = 'tipos_tramite';
    protected $primaryKey = 'tipo_tramite_id';

    protected $fillable = [
        'nombre_tramite',
        'descripcion',
        'categoria',
        'tiempo_estimado',
        'requiere_aprobacion',
        'departamento_responsable',
        'activo'
    ];

    protected $casts = [
        'requiere_aprobacion' => 'boolean',
        'activo' => 'boolean'
    ];

    public $timestamps = false;
}
