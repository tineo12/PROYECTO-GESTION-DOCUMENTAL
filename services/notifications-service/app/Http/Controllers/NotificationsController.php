<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Notificacion;
use App\Models\ConfiguracionNotificacion;
use Carbon\Carbon;

class NotificationsController extends Controller
{
    public function getMyNotifications(Request $request)
    {
        $userId = $request->auth->sub;
        $onlyUnread = $request->input('unread', false);

        $query = Notificacion::where('usuario_id', $userId);

        if ($onlyUnread) {
            $query->where('leida', false);
        }

        $notificaciones = $query->orderBy('fecha_notificacion', 'desc')
            ->limit(50)
            ->get();

        $noLeidas = Notificacion::where('usuario_id', $userId)
            ->where('leida', false)
            ->count();

        return response()->json([
            'success' => true,
            'total' => $notificaciones->count(),
            'no_leidas' => $noLeidas,
            'notificaciones' => $notificaciones->map(function($notif) {
                return [
                    'notificacion_id' => $notif->notificacion_id,
                    'tipo' => $notif->tipo_notificacion,
                    'modulo' => $notif->modulo_origen,
                    'titulo' => $notif->titulo,
                    'mensaje' => $notif->mensaje,
                    'prioridad' => $notif->prioridad,
                    'leida' => $notif->leida,
                    'fecha' => $notif->fecha_notificacion,
                    'accion_url' => $notif->accion_url
                ];
            })
        ]);
    }

public function markAsRead(Request $request, $notificationId)
{
    $userId = $request->auth->sub;

    $notificacion = Notificacion::where('notificacion_id', $notificationId)
        ->where('usuario_id', $userId)
        ->first();

    if (!$notificacion) {
        return response()->json([
            'success' => false,
            'message' => 'Notificación no encontrada'
        ], 404);
    }

    // Usar asignación directa en lugar de update()
    $notificacion->leida = true;
    $notificacion->fecha_lectura = Carbon::now();
    $notificacion->save();

    return response()->json([
        'success' => true,
        'message' => 'Notificación marcada como leída'
    ]);
}

    public function markAllAsRead(Request $request)
    {
        $userId = $request->auth->sub;

        Notificacion::where('usuario_id', $userId)
            ->where('leida', false)
            ->update([
                'leida' => true,
                'fecha_lectura' => Carbon::now()
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Todas las notificaciones marcadas como leídas'
        ]);
    }

    public function getUnreadCount(Request $request)
    {
        $userId = $request->auth->sub;

        $count = Notificacion::where('usuario_id', $userId)
            ->where('leida', false)
            ->count();

        return response()->json([
            'success' => true,
            'unread_count' => $count
        ]);
    }

    public function getNotificationSettings(Request $request)
    {
        $userId = $request->auth->sub;

        $config = ConfiguracionNotificacion::where('usuario_id', $userId)->first();

        if (!$config) {
            // Crear configuración por defecto
            $config = ConfiguracionNotificacion::create([
                'usuario_id' => $userId,
                'notificar_documentos' => true,
                'notificar_tramites' => true,
                'notificar_pagos' => true,
                'notificar_asistencias' => true,
                'canal_preferido' => 'Email',
                'frecuencia_resumen' => 'Inmediato'
            ]);
        }

        return response()->json([
            'success' => true,
            'configuracion' => $config
        ]);
    }

    public function updateNotificationSettings(Request $request)
    {
        $userId = $request->auth->sub;

        $this->validate($request, [
            'notificar_documentos' => 'boolean',
            'notificar_tramites' => 'boolean',
            'notificar_pagos' => 'boolean',
            'notificar_asistencias' => 'boolean',
            'canal_preferido' => 'in:Email,SMS,Push,Todos',
            'frecuencia_resumen' => 'in:Inmediato,Diario,Semanal,Ninguno'
        ]);

        $config = ConfiguracionNotificacion::updateOrCreate(
            ['usuario_id' => $userId],
            [
                'notificar_documentos' => $request->input('notificar_documentos', true),
                'notificar_tramites' => $request->input('notificar_tramites', true),
                'notificar_pagos' => $request->input('notificar_pagos', true),
                'notificar_asistencias' => $request->input('notificar_asistencias', true),
                'canal_preferido' => $request->input('canal_preferido', 'Email'),
                'frecuencia_resumen' => $request->input('frecuencia_resumen', 'Inmediato'),
                'fecha_actualizacion' => Carbon::now()
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Configuración actualizada',
            'configuracion' => $config
        ]);
    }

    public function deleteNotification(Request $request, $notificationId)
    {
        $userId = $request->auth->sub;

        $notificacion = Notificacion::where('notificacion_id', $notificationId)
            ->where('usuario_id', $userId)
            ->first();

        if (!$notificacion) {
            return response()->json([
                'success' => false,
                'message' => 'Notificación no encontrada'
            ], 404);
        }

        $notificacion->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notificación eliminada'
        ]);
    }
}
