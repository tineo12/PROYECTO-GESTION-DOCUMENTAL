<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetallePago extends Model
{
    protected $connection = 'payments';
    protected $table = 'detalle_pago';
    protected $primaryKey = 'detalle_pago_id';

    public $timestamps = false;

    protected $fillable = [
        'pago_id',
        'concepto',
        'cantidad',
        'monto_unitario',
        'monto_total',
        'tipo_concepto',
        'observaciones'
    ];

    protected $casts = [
        'cantidad' => 'float',
        'monto_unitario' => 'float',
        'monto_total' => 'float'
    ];

    public function pago()
    {
        return $this->belongsTo(Pago::class, 'pago_id', 'pago_id');
    }
}
