<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistorialTramite extends Model
{
    protected $table = 'historial_tramites';
    protected $primaryKey = 'historial_id';

    protected $fillable = [
        'tramite_id',
        'estado_anterior_id',
        'estado_nuevo_id',
        'usuario_responsable_id',
        'fecha_cambio',
        'comentario',
        'archivo_adjunto'
    ];

    protected $casts = [
        'fecha_cambio' => 'datetime'
    ];

    public $timestamps = false;

    public function tramite()
    {
        return $this->belongsTo(TramiteDocumentario::class, 'tramite_id', 'tramite_id');
    }

    public function estadoAnterior()
    {
        return $this->belongsTo(EstadoTramite::class, 'estado_anterior_id', 'estado_id');
    }

    public function estadoNuevo()
    {
        return $this->belongsTo(EstadoTramite::class, 'estado_nuevo_id', 'estado_id');
    }
}
