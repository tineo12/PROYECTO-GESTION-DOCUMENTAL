<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SesionUsuario;
use Carbon\Carbon;

class SessionsController extends Controller
{
    public function getActiveSessions(Request $request)
    {
        $userId = $request->auth->sub;

        $sesiones = SesionUsuario::where('usuario_id', $userId)
            ->where('activa', true)
            ->where('fecha_expiracion', '>', Carbon::now())
            ->orderBy('ultima_actividad', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'total_sesiones' => $sesiones->count(),
            'sesiones' => $sesiones->map(function($sesion) {
                return [
                    'sesion_id' => $sesion->sesion_id,
                    'ip_address' => $sesion->ip_address,
                    'user_agent' => $sesion->user_agent,
                    'fecha_inicio' => $sesion->fecha_inicio,
                    'ultima_actividad' => $sesion->ultima_actividad,
                    'expira_en' => $sesion->fecha_expiracion,
                    'es_sesion_actual' => false // Puedes mejorar esto comparando tokens
                ];
            })
        ]);
    }

    public function closeSession(Request $request, $sessionId)
    {
        $userId = $request->auth->sub;

        $sesion = SesionUsuario::where('sesion_id', $sessionId)
            ->where('usuario_id', $userId)
            ->first();

        if (!$sesion) {
            return response()->json([
                'success' => false,
                'message' => 'Sesión no encontrada'
            ], 404);
        }

        $sesion->activa = false;
        $sesion->save();

        return response()->json([
            'success' => true,
            'message' => 'Sesión cerrada exitosamente'
        ]);
    }

    public function closeAllSessions(Request $request)
    {
        $userId = $request->auth->sub;
        $currentToken = $request->bearerToken();

        // Cerrar todas las sesiones excepto la actual
        SesionUsuario::where('usuario_id', $userId)
            ->where('activa', true)
            ->where('token_sesion', '!=', $currentToken)
            ->update(['activa' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Todas las demás sesiones han sido cerradas'
        ]);
    }
}
