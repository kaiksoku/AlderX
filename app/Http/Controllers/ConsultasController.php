<?php

namespace App\Http\Controllers;

use App\Exports\ConsultaExport;
use App\Models\Movimiento;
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

        return view('operaciones.registros.consultasview', [
            'buscar' => $buscar,
            'movimientos' => $buscar === '' ? collect() : Movimiento::deEquipo($buscar)->get(),
        ]);
    }

    public function exportar(Request $request)
    {
        $request->validate(['buscar' => 'required|string|max:50']);

        $buscar = trim($request->input('buscar'));
        $nombre = preg_replace('/[^A-Za-z0-9\-]/', '', $buscar);

        return Excel::download(new ConsultaExport($buscar), "consulta_equipo_{$nombre}.xlsx");
    }
}
