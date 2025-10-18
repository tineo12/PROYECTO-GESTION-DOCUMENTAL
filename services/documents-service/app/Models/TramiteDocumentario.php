<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TramiteDocumentario extends Model
{
    protected $table = 'tramite_documentario';
    protected $primaryKey = 'tramite_id';

    protected $fillable = [
        'tipo_tramite_id',
        'usuario_solicitante_id',
        'numero_tramite',
        'asunto',
        'descripcion',
        'estado_actual_id',
        'porcentaje_avance',
        'prioridad',
        'fecha_solicitud',
        'fecha_estimada',
        'fecha_finalizacion',
        'asignado_id',
        'documento_resultante_id',
        'observaciones'
    ];

    protected $casts = [
        'fecha_solicitud' => 'datetime',
        'fecha_estimada' => 'date',
        'fecha_finalizacion' => 'datetime',
        'porcentaje_avance' => 'integer'
    ];

    public $timestamps = false;

    public function tipoTramite()
    {
        return $this->belongsTo(TipoTramite::class, 'tipo_tramite_id', 'tipo_tramite_id');
    }

    public function estadoActual()
    {
        return $this->belongsTo(EstadoTramite::class, 'estado_actual_id', 'estado_id');
    }

    public function historial()
    {
        return $this->hasMany(HistorialTramite::class, 'tramite_id', 'tramite_id');
    }

    public function documentoResultante()
    {
        return $this->belongsTo(DocumentoLaboral::class, 'documento_resultante_id', 'documento_id');
    }
}
