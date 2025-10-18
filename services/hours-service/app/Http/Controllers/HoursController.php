<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Asistencia;
use App\Models\Horario;
use Carbon\Carbon;

class HoursController extends Controller
{
    public function calculateHours(Request $request)
    {
        $userId = $request->auth->sub;
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        $asistencias = Asistencia::where('usuario_id', $userId)
            ->whereBetween('fecha', [$startDate, $endDate])
            ->with('horario')
            ->get();

        $totalHoras = $asistencias->sum('horas_trabajadas');
        $diasTrabajados = $asistencias->groupBy('fecha')->count();
        $promedioDiario = $diasTrabajados > 0 ? round($totalHoras / $diasTrabajados, 2) : 0;

        $detalles = $asistencias->map(function($asistencia) {
            return [
                'fecha' => $asistencia->fecha->format('Y-m-d'),
                'dia' => $asistencia->fecha->locale('es')->isoFormat('dddd'),
                'curso' => $asistencia->horario->curso_nombre,
                'hora_entrada' => $asistencia->hora_entrada,
                'hora_salida' => $asistencia->hora_salida,
                'horas_trabajadas' => $asistencia->horas_trabajadas,
                'estado' => $asistencia->estado,
                'aula' => $asistencia->horario->aula
            ];
        });

        return response()->json([
            'success' => true,
            'periodo' => [
                'inicio' => $startDate,
                'fin' => $endDate
            ],
            'resumen' => [
                'total_horas' => round($totalHoras, 2),
                'dias_trabajados' => $diasTrabajados,
                'promedio_diario' => $promedioDiario
            ],
            'detalles' => $detalles
        ]);
    }

    public function getSchedule(Request $request)
    {
        $userId = $request->auth->sub;

        $horarios = Horario::where('usuario_id', $userId)
            ->where('activo', true)
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->get()
            ->map(function($horario) {
                return [
                    'id' => $horario->horario_id,
                    'curso' => $horario->curso_nombre,
                    'dia' => $horario->dia_semana,
                    'hora_inicio' => $horario->hora_inicio,
                    'hora_fin' => $horario->hora_fin,
                    'aula' => $horario->aula
                ];
            });

        return response()->json([
            'success' => true,
            'horarios' => $horarios
        ]);
    }

    public function registerAttendance(Request $request)
    {
        $userId = $request->auth->sub;

        $this->validate($request, [
            'horario_id' => 'required|exists:horarios,horario_id',
            'fecha' => 'required|date',
            'hora_entrada' => 'required',
            'hora_salida' => 'required'
        ]);

        $horaEntrada = Carbon::parse($request->hora_entrada);
        $horaSalida = Carbon::parse($request->hora_salida);
        $horasTrabajadas = $horaSalida->diffInHours($horaEntrada, true);

        $asistencia = Asistencia::create([
            'usuario_id' => $userId,
            'horario_id' => $request->horario_id,
            'fecha' => $request->fecha,
            'hora_entrada' => $request->hora_entrada,
            'hora_salida' => $request->hora_salida,
            'horas_trabajadas' => round($horasTrabajadas, 2),
            'estado' => 'Presente',
            'observaciones' => $request->observaciones
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Asistencia registrada correctamente',
            'asistencia' => $asistencia
        ], 201);
    }
}
