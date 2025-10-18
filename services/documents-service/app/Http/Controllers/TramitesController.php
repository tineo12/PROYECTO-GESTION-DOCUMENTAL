<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TramiteDocumentario;
use App\Models\TipoTramite;
use App\Models\EstadoTramite;
use App\Models\HistorialTramite;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TramitesController extends Controller
{
    public function getMyTramites(Request $request)
    {
        $userId = $request->auth->sub;

        $tramites = TramiteDocumentario::where('usuario_solicitante_id', $userId)
            ->with(['tipoTramite', 'estadoActual'])
            ->orderBy('fecha_solicitud', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'total' => $tramites->count(),
            'tramites' => $tramites->map(function($tramite) {
                return [
                    'tramite_id' => $tramite->tramite_id,
                    'numero_tramite' => $tramite->numero_tramite,
                    'tipo' => $tramite->tipoTramite->nombre_tramite ?? 'Sin tipo',
                    'asunto' => $tramite->asunto,
                    'estado' => $tramite->estadoActual->nombre_estado ?? 'Pendiente',
                    'porcentaje_avance' => $tramite->porcentaje_avance,
                    'prioridad' => $tramite->prioridad,
                    'fecha_solicitud' => $tramite->fecha_solicitud,
                    'fecha_estimada' => $tramite->fecha_estimada,
                    'color_estado' => $tramite->estadoActual->color_badge ?? '#gray'
                ];
            })
        ]);
    }

    public function getTramiteDetails(Request $request, $tramiteId)
    {
        $userId = $request->auth->sub;

        $tramite = TramiteDocumentario::where('tramite_id', $tramiteId)
            ->where('usuario_solicitante_id', $userId)
            ->with(['tipoTramite', 'estadoActual', 'historial.estadoNuevo', 'documentoResultante'])
            ->first();

        if (!$tramite) {
            return response()->json([
                'success' => false,
                'message' => 'Trámite no encontrado'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'tramite' => [
                'tramite_id' => $tramite->tramite_id,
                'numero_tramite' => $tramite->numero_tramite,
                'tipo' => $tramite->tipoTramite->nombre_tramite ?? 'Sin tipo',
                'asunto' => $tramite->asunto,
                'descripcion' => $tramite->descripcion,
                'estado_actual' => $tramite->estadoActual->nombre_estado ?? 'Pendiente',
                'porcentaje_avance' => $tramite->porcentaje_avance,
                'prioridad' => $tramite->prioridad,
                'fecha_solicitud' => $tramite->fecha_solicitud,
                'fecha_estimada' => $tramite->fecha_estimada,
                'fecha_finalizacion' => $tramite->fecha_finalizacion,
                'observaciones' => $tramite->observaciones,
                'documento_resultante' => $tramite->documentoResultante ? [
                    'documento_id' => $tramite->documentoResultante->documento_id,
                    'titulo' => $tramite->documentoResultante->titulo_documento
                ] : null,
                'historial' => $tramite->historial->map(function($h) {
                    return [
                        'fecha' => $h->fecha_cambio,
                        'estado' => $h->estadoNuevo->nombre_estado ?? '',
                        'comentario' => $h->comentario
                    ];
                })
            ]
        ]);
    }

    public function createTramite(Request $request)
    {
        $userId = $request->auth->sub;

        $this->validate($request, [
            'tipo_tramite_id' => 'required|integer|exists:tipos_tramite,tipo_tramite_id',
            'asunto' => 'required|string|max:200',
            'descripcion' => 'required|string',
            'prioridad' => 'required|in:Baja,Media,Alta,Urgente'
        ]);

        // Obtener el estado inicial
        $estadoInicial = EstadoTramite::where('orden', 1)->first();

        if (!$estadoInicial) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró estado inicial configurado'
            ], 500);
        }

        // Generar número de trámite
        $numeroTramite = 'TRAM-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

        // Calcular fecha estimada
        $tipoTramite = TipoTramite::find($request->tipo_tramite_id);
        $fechaEstimada = Carbon::now()->addDays($tipoTramite->tiempo_estimado ?? 7);

        $tramite = TramiteDocumentario::create([
            'tipo_tramite_id' => $request->tipo_tramite_id,
            'usuario_solicitante_id' => $userId,
            'numero_tramite' => $numeroTramite,
            'asunto' => $request->asunto,
            'descripcion' => $request->descripcion,
            'estado_actual_id' => $estadoInicial->estado_id,
            'porcentaje_avance' => $estadoInicial->porcentaje_avance,
            'prioridad' => $request->prioridad,
            'fecha_solicitud' => Carbon::now(),
            'fecha_estimada' => $fechaEstimada
        ]);

        // Registrar en historial
        HistorialTramite::create([
            'tramite_id' => $tramite->tramite_id,
            'estado_nuevo_id' => $estadoInicial->estado_id,
            'usuario_responsable_id' => $userId,
            'fecha_cambio' => Carbon::now(),
            'comentario' => 'Trámite creado'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Trámite creado exitosamente',
            'tramite' => [
                'tramite_id' => $tramite->tramite_id,
                'numero_tramite' => $tramite->numero_tramite,
                'estado' => $estadoInicial->nombre_estado,
                'porcentaje_avance' => $estadoInicial->porcentaje_avance
            ]
        ], 201);
    }

    public function getTiposTramite(Request $request)
    {
        $tipos = TipoTramite::where('activo', true)
            ->orderBy('nombre_tramite')
            ->get();

        return response()->json([
            'success' => true,
            'tipos_tramite' => $tipos->map(function($tipo) {
                return [
                    'tipo_tramite_id' => $tipo->tipo_tramite_id,
                    'nombre' => $tipo->nombre_tramite,
                    'descripcion' => $tipo->descripcion,
                    'categoria' => $tipo->categoria,
                    'tiempo_estimado' => $tipo->tiempo_estimado,
                    'requiere_aprobacion' => $tipo->requiere_aprobacion
                ];
            })
        ]);
    }

    public function getEstadosTramite(Request $request)
    {
        $estados = EstadoTramite::where('activo', true)
            ->orderBy('orden')
            ->get();

        return response()->json([
            'success' => true,
            'estados' => $estados
        ]);
    }

    public function cancelTramite(Request $request, $tramiteId)
    {
        $userId = $request->auth->sub;

        $tramite = TramiteDocumentario::where('tramite_id', $tramiteId)
            ->where('usuario_solicitante_id', $userId)
            ->first();

        if (!$tramite) {
            return response()->json([
                'success' => false,
                'message' => 'Trámite no encontrado'
            ], 404);
        }

        // Buscar estado "Cancelado" o "Anulado"
        $estadoCancelado = EstadoTramite::where('nombre_estado', 'LIKE', '%Cancel%')
            ->orWhere('nombre_estado', 'LIKE', '%Anulad%')
            ->first();

        if ($estadoCancelado) {
            $estadoAnterior = $tramite->estado_actual_id;

            $tramite->update([
                'estado_actual_id' => $estadoCancelado->estado_id,
                'porcentaje_avance' => 0
            ]);

            // Registrar en historial
            HistorialTramite::create([
                'tramite_id' => $tramite->tramite_id,
                'estado_anterior_id' => $estadoAnterior,
                'estado_nuevo_id' => $estadoCancelado->estado_id,
                'usuario_responsable_id' => $userId,
                'fecha_cambio' => Carbon::now(),
                'comentario' => $request->input('motivo', 'Cancelado por el usuario')
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Trámite cancelado exitosamente'
        ]);
    }
}
