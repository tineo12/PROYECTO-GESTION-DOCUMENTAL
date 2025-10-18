<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rol extends Model
{
    protected $table = 'roles';
    protected $primaryKey = 'rol_id';

    protected $fillable = [
        'nombre_rol',
        'descripcion',
        'nivel_acceso',
        'permisos',
        'activo'
    ];

    protected $casts = [
        'permisos' => 'array',
        'activo' => 'boolean',
        'nivel_acceso' => 'integer'
    ];

    public $timestamps = false;

    public function usuarios()
    {
        return $this->hasMany(User::class, 'rol_id', 'rol_id');
    }
}
