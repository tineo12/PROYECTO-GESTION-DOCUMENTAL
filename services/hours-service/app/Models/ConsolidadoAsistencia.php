<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsolidadoAsistencia extends Model
{
    protected $connection = 'payments';
    protected $table = 'consolidado_asistencias';
    protected $primaryKey = 'consolidado_id';

    protected $fillable = [
        'docente_id',
        'anio',
        'mes',
        'total_horas_trabajadas',
        'total_dias_asistidos',
        'total_faltas',
        'total_tardanzas',
        'total_permisos',
        'monto_base_calculado',
        'monto_bonificaciones',
        'monto_deducciones',
        'monto_total',
        'aprobado_supervisor',
        'fecha_aprobacion_supervisor',
        'aprobado_contabilidad',
        'fecha_aprobacion_contabilidad',
        'fecha_generacion'
    ];

    protected $casts = [
        'anio' => 'integer',
        'mes' => 'integer',
        'total_horas_trabajadas' => 'float',
        'monto_base_calculado' => 'float',
        'monto_bonificaciones' => 'float',
        'monto_deducciones' => 'float',
        'monto_total' => 'float',
        'aprobado_supervisor' => 'boolean',
        'aprobado_contabilidad' => 'boolean',
        'fecha_aprobacion_supervisor' => 'datetime',
        'fecha_aprobacion_contabilidad' => 'datetime',
        'fecha_generacion' => 'datetime'
    ];

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'consolidado_id', 'consolidado_id');
    }
}
