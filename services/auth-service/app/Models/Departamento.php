<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Departamento extends Model
{
    protected $table = 'departamentos';
    protected $primaryKey = 'departamento_id';

    protected $fillable = [
        'nombre_departamento',
        'descripcion',
        'jefe_departamento_id',
        'codigo_departamento',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    public $timestamps = false;

    public function usuarios()
    {
        return $this->hasMany(User::class, 'departamento_id', 'departamento_id');
    }

    public function jefe()
    {
        return $this->belongsTo(User::class, 'jefe_departamento_id', 'usuario_id');
    }
}
