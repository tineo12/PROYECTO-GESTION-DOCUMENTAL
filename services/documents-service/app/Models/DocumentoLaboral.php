<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentoLaboral extends Model
{
    protected $table = 'documentos_laborales';
    protected $primaryKey = 'documento_id';

    protected $fillable = [
        'tipo_documento_id',
        'usuario_destino_id',
        'numero_documento',
        'titulo_documento',
        'descripcion',
        'ruta_archivo',
        'nombre_archivo',
        'tamano_archivo',
        'formato_archivo',
        'hash_archivo',
        'fecha_emision',
        'fecha_vencimiento',
        'es_confidencial',
        'requiere_notificacion',
        'usuario_creador_id',
        'activo'
    ];

    protected $casts = [
        'fecha_emision' => 'date',
        'fecha_vencimiento' => 'date',
        'es_confidencial' => 'boolean',
        'requiere_notificacion' => 'boolean',
        'activo' => 'boolean',
        'tamano_archivo' => 'integer'
    ];

    const CREATED_AT = 'fecha_creacion';
    const UPDATED_AT = 'ultima_modificacion';

    public function tipoDocumento()
    {
        return $this->belongsTo(TipoDocumento::class, 'tipo_documento_id', 'tipo_documento_id');
    }

    public function accesos()
    {
        return $this->hasMany(AccesoDocumento::class, 'documento_id', 'documento_id');
    }
}
