<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DocumentoLaboral;
use App\Models\AccesoDocumento;
use App\Models\TipoDocumento;
use Carbon\Carbon;

class DocumentsController extends Controller
{
    public function getMyDocuments(Request $request)
    {
        $userId = $request->auth->sub;

        $documentos = DocumentoLaboral::where('usuario_destino_id', $userId)
            ->where('activo', true)
            ->with('tipoDocumento')
            ->orderBy('fecha_creacion', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'total' => $documentos->count(),
            'documentos' => $documentos->map(function($doc) {
                return [
                    'documento_id' => $doc->documento_id,
                    'titulo' => $doc->titulo_documento,
                    'tipo' => $doc->tipoDocumento->nombre_tipo ?? 'Sin tipo',
                    'numero' => $doc->numero_documento,
                    'descripcion' => $doc->descripcion,
                    'fecha_emision' => $doc->fecha_emision,
                    'fecha_vencimiento' => $doc->fecha_vencimiento,
                    'formato' => $doc->formato_archivo,
                    'tamano' => $doc->tamano_archivo,
                    'es_confidencial' => $doc->es_confidencial,
                    'fecha_creacion' => $doc->fecha_creacion
                ];
            })
        ]);
    }

    public function getDocumentDetails(Request $request, $documentId)
    {
        $userId = $request->auth->sub;

        $documento = DocumentoLaboral::where('documento_id', $documentId)
            ->where('usuario_destino_id', $userId)
            ->with('tipoDocumento')
            ->first();

        if (!$documento) {
            return response()->json([
                'success' => false,
                'message' => 'Documento no encontrado o sin acceso'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'documento' => [
                'documento_id' => $documento->documento_id,
                'titulo' => $documento->titulo_documento,
                'tipo' => $documento->tipoDocumento->nombre_tipo ?? 'Sin tipo',
                'numero' => $documento->numero_documento,
                'descripcion' => $documento->descripcion,
                'fecha_emision' => $documento->fecha_emision,
                'fecha_vencimiento' => $documento->fecha_vencimiento,
                'formato' => $documento->formato_archivo,
                'tamano' => $documento->tamano_archivo,
                'es_confidencial' => $documento->es_confidencial,
                'nombre_archivo' => $documento->nombre_archivo,
                'hash' => $documento->hash_archivo
            ]
        ]);
    }

    public function downloadDocument(Request $request, $documentId)
    {
        $userId = $request->auth->sub;

        $documento = DocumentoLaboral::where('documento_id', $documentId)
            ->where('usuario_destino_id', $userId)
            ->first();

        if (!$documento) {
            return response()->json([
                'success' => false,
                'message' => 'Documento no encontrado o sin acceso'
            ], 404);
        }

        // Registrar acceso
        AccesoDocumento::create([
            'documento_id' => $documentId,
            'usuario_id' => $userId,
            'fecha_acceso' => Carbon::now(),
            'tipo_acceso' => 'Descarga',
            'direccion_ip' => $request->ip(),
            'navegador' => $request->userAgent(),
            'exitoso' => true
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Descarga autorizada',
            'documento' => [
                'nombre_archivo' => $documento->nombre_archivo,
                'ruta_descarga' => $documento->ruta_archivo,
                'formato' => $documento->formato_archivo
            ]
        ]);
    }

    public function getDocumentTypes(Request $request)
    {
        $tipos = TipoDocumento::where('activo', true)
            ->orderBy('nombre_tipo')
            ->get();

        return response()->json([
            'success' => true,
            'tipos_documento' => $tipos
        ]);
    }

    public function getAccessHistory(Request $request, $documentId)
    {
        $userId = $request->auth->sub;

        // Verificar que el documento pertenece al usuario
        $documento = DocumentoLaboral::where('documento_id', $documentId)
            ->where('usuario_destino_id', $userId)
            ->first();

        if (!$documento) {
            return response()->json([
                'success' => false,
                'message' => 'Documento no encontrado'
            ], 404);
        }

        $accesos = AccesoDocumento::where('documento_id', $documentId)
            ->orderBy('fecha_acceso', 'desc')
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'historial' => $accesos->map(function($acc) {
                return [
                    'fecha' => $acc->fecha_acceso,
                    'tipo' => $acc->tipo_acceso,
                    'ip' => $acc->direccion_ip,
                    'exitoso' => $acc->exitoso
                ];
            })
        ]);
    }
}
