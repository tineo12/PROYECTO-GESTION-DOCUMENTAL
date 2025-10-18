<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Laravel\Lumen\Auth\Authorizable;

class User extends Model implements AuthenticatableContract, AuthorizableContract
{
    use Authenticatable, Authorizable;

    protected $table = 'usuarios';
    protected $primaryKey = 'usuario_id';

    protected $fillable = [
        'numero_documento',
        'tipo_documento',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'email',
        'telefono',
        'departamento_id',
        'rol_id',
        'username',
        'password_hash',
        'salt_hash',
        'fecha_contratacion',
        'activo',
        'es_docente'
    ];

    protected $hidden = [
        'password_hash',
        'salt_hash'
    ];

    protected $casts = [
        'activo' => 'boolean',
        'es_docente' => 'boolean',
        'fecha_contratacion' => 'date',
        'usuario_id' => 'integer',
        'departamento_id' => 'integer',
        'rol_id' => 'integer'
    ];

    public $timestamps = true;
    const CREATED_AT = 'fecha_registro';
    const UPDATED_AT = 'ultimo_acceso';

    // ========== RELACIONES ==========

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'rol_id', 'rol_id');
    }

    public function departamento()
    {
        return $this->belongsTo(Departamento::class, 'departamento_id', 'departamento_id');
    }

    public function docente()
    {
        return $this->hasOne(Docente::class, 'usuario_id', 'usuario_id');
    }

    public function sesiones()
    {
        return $this->hasMany(SesionUsuario::class, 'usuario_id', 'usuario_id');
    }

    public function sesionesActivas()
    {
        return $this->hasMany(SesionUsuario::class, 'usuario_id', 'usuario_id')
                    ->where('activa', true);
    }

    public function auditorias()
    {
        return $this->hasMany(AuditoriaGeneral::class, 'usuario_id', 'usuario_id');
    }

    // ========== MÉTODOS AUXILIARES ==========

    public function hasRole($roleName)
    {
        return $this->rol && $this->rol->nombre_rol === $roleName;
    }

    public function isDocente()
    {
        return $this->es_docente === true;
    }

    public function getNombreCompletoAttribute()
    {
        return trim("{$this->nombres} {$this->apellido_paterno} {$this->apellido_materno}");
    }

    // Método para Laravel Lumen Auth
    public function getAuthPassword()
    {
        return $this->password_hash;
    }
}
