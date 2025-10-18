<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    protected $connection = 'payments';
    protected $table = 'pagos';
    protected $primaryKey = 'pago_id';

    protected $fillable = [
        'docente_id',
        'consolidado_id',
        'numero_boleta',
        'periodo_inicio',
        'periodo_fin',
        'monto_total',
        'estado_pago',
        'fecha_generacion',
        'fecha_aprobacion',
        'fecha_pago',
        'metodo_pago',
        'numero_operacion',
        'observaciones_pago',
        'pdf_url'
    ];

    protected $casts = [
        'periodo_inicio' => 'date',
        'periodo_fin' => 'date',
        'fecha_generacion' => 'datetime',
        'fecha_aprobacion' => 'datetime',
        'fecha_pago' => 'date',
        'monto_total' => 'float'
    ];

    public function detalles()
    {
        return $this->hasMany(DetallePago::class, 'pago_id', 'pago_id');
    }

    public function consolidado()
    {
        return $this->belongsTo(ConsolidadoAsistencia::class, 'consolidado_id', 'consolidado_id');
    }
}
