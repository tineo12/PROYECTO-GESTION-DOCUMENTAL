<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Departamento;

class DepartamentosController extends Controller
{
    public function getDepartamentos(Request $request)
    {
        $departamentos = Departamento::with('jefe')
            ->where('activo', true)
            ->get();

        return response()->json([
            'success' => true,
            'departamentos' => $departamentos->map(function($dept) {
                return [
                    'departamento_id' => $dept->departamento_id,
                    'nombre' => $dept->nombre_departamento,
                    'descripcion' => $dept->descripcion,
                    'codigo' => $dept->codigo_departamento,
                    'jefe' => $dept->jefe ? [
                        'nombre' => $dept->jefe->nombres . ' ' . $dept->jefe->apellido_paterno,
                        'email' => $dept->jefe->email
                    ] : null,
                    'activo' => $dept->activo
                ];
            })
        ]);
    }

    public function getDepartmentUsers(Request $request, $deptId)
    {
        $departamento = Departamento::with('usuarios')->find($deptId);

        if (!$departamento) {
            return response()->json([
                'success' => false,
                'message' => 'Departamento no encontrado'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'departamento' => $departamento->nombre_departamento,
            'total_usuarios' => $departamento->usuarios->count(),
            'usuarios' => $departamento->usuarios->map(function($user) {
                return [
                    'usuario_id' => $user->usuario_id,
                    'nombre' => $user->nombres . ' ' . $user->apellido_paterno,
                    'email' => $user->email,
                    'es_docente' => $user->es_docente,
                    'activo' => $user->activo
                ];
            })
        ]);
    }
}
