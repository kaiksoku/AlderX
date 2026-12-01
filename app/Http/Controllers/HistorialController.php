<?php

namespace App\Http\Controllers;

use App\Exports\HistorialExport;
use App\Models\Movimiento;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class HistorialController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        [$desde, $hasta] = $this->rangoFechas($request);

        return view('operaciones.registros.historialview', [
            'movimientos' => Movimiento::historial($desde, $hasta)->get(),
            'desde' => $desde,
            'hasta' => $hasta,
        ]);
    }

    public function exportar(Request $request)
    {
        [$desde, $hasta] = $this->rangoFechas($request);

        return Excel::download(
            new HistorialExport($desde, $hasta),
            "historial_movimientos_{$desde}_a_{$hasta}.xlsx"
        );
    }

    /**
     * Valida y devuelve el rango de fechas [desde, hasta] (por defecto, los últimos 7 días hasta hoy).
     */
    private function rangoFechas(Request $request): array
    {
        $request->validate([
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
        ], [
            'hasta.after_or_equal' => 'La fecha "Hasta" no puede ser anterior a la fecha "Desde"',
        ]);

        $hasta = $request->filled('hasta') ? Carbon::parse($request->hasta) : Carbon::today();
        $desde = $request->filled('desde') ? Carbon::parse($request->desde) : $hasta->copy()->subDays(7);

        return [$desde->toDateString(), $hasta->toDateString()];
    }
}
