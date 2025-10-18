<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuditoriaGeneral;

class AuditoriaController extends Controller
{
    public function getAuditoriaGeneral(Request $request)
    {
        $userId = $request->auth->sub;

        // Verificar si el usuario tiene permisos (rol admin)
        $user = \App\Models\User::with('rol')->find($userId);

        if (!$user || !$user->rol || $user->rol->nivel_acceso < 90) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permisos para acceder a esta información'
            ], 403);
        }

        $limit = $request->input('limit', 50);
        $accion = $request->input('accion');
        $tabla = $request->input('tabla');
        $usuarioFiltro = $request->input('usuario_id');

        $query = AuditoriaGeneral::with('usuario');

        if ($accion) {
            $query->where('accion', $accion);
        }

        if ($tabla) {
            $query->where('tabla_afectada', $tabla);
        }

        if ($usuarioFiltro) {
            $query->where('usuario_id', $usuarioFiltro);
        }

        $auditorias = $query->orderBy('fecha_accion', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'total' => $auditorias->count(),
            'auditorias' => $auditorias->map(function($audit) {
                return [
                    'auditoria_id' => $audit->auditoria_id,
                    'usuario' => $audit->usuario ? [
                        'usuario_id' => $audit->usuario->usuario_id,
                        'nombre' => $audit->usuario->nombres . ' ' . $audit->usuario->apellido_paterno,
                        'email' => $audit->usuario->email
                    ] : null,
                    'accion' => $audit->accion,
                    'tabla' => $audit->tabla_afectada,
                    'registro_id' => $audit->registro_id,
                    'fecha' => $audit->fecha_accion,
                    'ip' => $audit->ip_address,
                    'datos_anteriores' => $audit->datos_anteriores,
                    'datos_nuevos' => $audit->datos_nuevos
                ];
            })
        ]);
    }

    public function getMyAudits(Request $request)
    {
        $userId = $request->auth->sub;
        $limit = $request->input('limit', 30);

        $auditorias = AuditoriaGeneral::where('usuario_id', $userId)
            ->orderBy('fecha_accion', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'total' => $auditorias->count(),
            'auditorias' => $auditorias
        ]);
    }
}
