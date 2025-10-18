<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Rol;

class RolesController extends Controller
{
    public function getRoles(Request $request)
    {
        $roles = Rol::where('activo', true)
            ->orderBy('nivel_acceso')
            ->get();

        return response()->json([
            'success' => true,
            'roles' => $roles
        ]);
    }

    public function getRoleDetails(Request $request, $roleId)
    {
        $rol = Rol::with('usuarios')->find($roleId);

        if (!$rol) {
            return response()->json([
                'success' => false,
                'message' => 'Rol no encontrado'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'rol' => [
                'rol_id' => $rol->rol_id,
                'nombre' => $rol->nombre_rol,
                'descripcion' => $rol->descripcion,
                'nivel_acceso' => $rol->nivel_acceso,
                'permisos' => $rol->permisos,
                'total_usuarios' => $rol->usuarios->count(),
                'activo' => $rol->activo
            ]
        ]);
    }

    public function checkPermission(Request $request)
    {
        $userId = $request->auth->sub;
        $permission = $request->input('permission');

        $user = \App\Models\User::with('rol')->find($userId);

        if (!$user || !$user->rol) {
            return response()->json([
                'success' => false,
                'has_permission' => false,
                'message' => 'Usuario o rol no encontrado'
            ], 404);
        }

        $permisos = $user->rol->permisos ?? [];
        $hasPermission = in_array($permission, $permisos);

        return response()->json([
            'success' => true,
            'has_permission' => $hasPermission,
            'user_role' => $user->rol->nombre_rol,
            'user_permissions' => $permisos
        ]);
    }
}
