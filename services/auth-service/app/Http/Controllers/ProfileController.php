<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\AuditoriaGeneral;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class ProfileController extends Controller
{
    public function getProfile(Request $request)
    {
        $userId = $request->auth->sub;

        $user = User::with(['rol', 'departamento', 'docente'])
            ->find($userId);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'usuario' => [
                'usuario_id' => $user->usuario_id,
                'nombres' => $user->nombres,
                'apellido_paterno' => $user->apellido_paterno,
                'apellido_materno' => $user->apellido_materno,
                'nombre_completo' => $user->nombres . ' ' . $user->apellido_paterno . ' ' . $user->apellido_materno,
                'email' => $user->email,
                'telefono' => $user->telefono,
                'tipo_documento' => $user->tipo_documento,
                'numero_documento' => $user->numero_documento,
                'username' => $user->username,
                'fecha_contratacion' => $user->fecha_contratacion,
                'fecha_registro' => $user->fecha_registro,
                'ultimo_acceso' => $user->ultimo_acceso,
                'activo' => $user->activo,
                'es_docente' => $user->es_docente,
                'rol' => $user->rol ? [
                    'rol_id' => $user->rol->rol_id,
                    'nombre' => $user->rol->nombre_rol,
                    'nivel_acceso' => $user->rol->nivel_acceso
                ] : null,
                'departamento' => $user->departamento ? [
                    'departamento_id' => $user->departamento->departamento_id,
                    'nombre' => $user->departamento->nombre_departamento
                ] : null,
                'info_docente' => $user->docente ? [
                    'codigo_docente' => $user->docente->codigo_docente,
                    'especialidad' => $user->docente->especialidad,
                    'grado_academico' => $user->docente->grado_academico,
                    'fecha_ingreso' => $user->docente->fecha_ingreso,
                    'tipo_contrato' => $user->docente->tipo_contrato,
                    'carga_horaria_semanal' => $user->docente->carga_horaria_semanal,
                    'categoria' => $user->docente->categoria
                ] : null
            ]
        ]);
    }

    public function updateProfile(Request $request)
    {
        $userId = $request->auth->sub;

        $this->validate($request, [
            'telefono' => 'string|max:20',
            'email' => 'email|unique:usuarios,email,' . $userId . ',usuario_id'
        ]);

        $user = User::find($userId);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        $datosAnteriores = [
            'telefono' => $user->telefono,
            'email' => $user->email
        ];

        // Actualizar solo campos permitidos
        if ($request->has('telefono')) {
            $user->telefono = $request->telefono;
        }

        if ($request->has('email')) {
            $user->email = $request->email;
        }

        $user->save();

        // Registrar en auditoría
        AuditoriaGeneral::create([
            'usuario_id' => $userId,
            'accion' => 'UPDATE',
            'tabla_afectada' => 'usuarios',
            'registro_id' => $userId,
            'datos_anteriores' => $datosAnteriores,
            'datos_nuevos' => [
                'telefono' => $user->telefono,
                'email' => $user->email
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'fecha_accion' => Carbon::now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Perfil actualizado exitosamente',
            'usuario' => [
                'telefono' => $user->telefono,
                'email' => $user->email
            ]
        ]);
    }

    public function changePassword(Request $request)
    {
        $userId = $request->auth->sub;

        $this->validate($request, [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6',
            'confirm_password' => 'required|string|same:new_password'
        ]);

        $user = User::find($userId);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        // Verificar contraseña actual
        if (!Hash::check($request->current_password, $user->password_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'La contraseña actual es incorrecta'
            ], 401);
        }

        // Actualizar contraseña
        $user->password_hash = Hash::make($request->new_password);
        $user->save();

        // Registrar en auditoría
        AuditoriaGeneral::create([
            'usuario_id' => $userId,
            'accion' => 'CHANGE_PASSWORD',
            'tabla_afectada' => 'usuarios',
            'registro_id' => $userId,
            'datos_anteriores' => null,
            'datos_nuevos' => ['password_changed' => true],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'fecha_accion' => Carbon::now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Contraseña cambiada exitosamente'
        ]);
    }

    public function getActivityHistory(Request $request)
    {
        $userId = $request->auth->sub;
        $limit = $request->input('limit', 20);

        $actividades = AuditoriaGeneral::where('usuario_id', $userId)
            ->orderBy('fecha_accion', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'total' => $actividades->count(),
            'actividades' => $actividades->map(function($audit) {
                return [
                    'auditoria_id' => $audit->auditoria_id,
                    'accion' => $audit->accion,
                    'tabla' => $audit->tabla_afectada,
                    'fecha' => $audit->fecha_accion,
                    'ip' => $audit->ip_address
                ];
            })
        ]);
    }
}
