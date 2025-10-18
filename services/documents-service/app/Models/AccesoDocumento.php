<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccesoDocumento extends Model
{
    protected $table = 'acceso_documentos';
    protected $primaryKey = 'acceso_id';

    protected $fillable = [
        'documento_id',
        'usuario_id',
        'fecha_acceso',
        'tipo_acceso',
        'direccion_ip',
        'navegador',
        'exitoso'
    ];

    protected $casts = [
        'fecha_acceso' => 'datetime',
        'exitoso' => 'boolean'
    ];

    public $timestamps = false;

    public function documento()
    {
        return $this->belongsTo(DocumentoLaboral::class, 'documento_id', 'documento_id');
    }
}
