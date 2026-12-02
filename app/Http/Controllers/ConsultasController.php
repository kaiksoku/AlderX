<?php

namespace App\Http\Controllers;

use App\Exports\ConsultaExport;
use App\Models\Movimiento;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ConsultasController extends Controller
{

    public function __construct()
        {
            $this->middleware('auth');
            
        }


    public function index(Request $request)
    {
        $request->validate(['buscar' => 'nullable|string|max:50']);

        $buscar = trim((string) $request->input('buscar', ''));
        [$desde, $hasta] = $this->rangoFechas($request);

        return view('operaciones.registros.consultasview', [
            'buscar' => $buscar,
            'desde' => $desde,
            'hasta' => $hasta,
            'movimientos' => $buscar === '' ? collect() : Movimiento::deEquipo($buscar, $desde, $hasta)->get(),
        ]);
    }

    public function exportar(Request $request)
    {
        $request->validate(['buscar' => 'required|string|max:50']);

        $buscar = trim($request->input('buscar'));
        $nombre = preg_replace('/[^A-Za-z0-9\-]/', '', $buscar);
        [$desde, $hasta] = $this->rangoFechas($request);

        return Excel::download(new ConsultaExport($buscar, $desde, $hasta), "consulta_equipo_{$nombre}.xlsx");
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
