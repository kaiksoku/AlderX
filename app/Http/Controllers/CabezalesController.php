<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\CabezalesExport;
use App\Models\Cabezal;

class CabezalesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function show(Request $request)
    {
        $cabezales = Cabezal::query()
            ->filtrar($this->filtros($request))
            ->orderBy('cab_numero')
            ->paginate(50)
            ->withQueryString();

        // Valores disponibles en cada columna para los filtros del encabezado
        $opciones = [];
        foreach (Cabezal::FILTRABLES as $columna) {
            $opciones[$columna] = Cabezal::query()
                ->whereNotNull($columna)
                ->distinct()
                ->orderBy($columna)
                ->pluck($columna);
        }

        return view('Cabezales.cabezalesview', compact('cabezales', 'opciones'));
    }

    public function exportar(Request $request)
    {
        return Excel::download(
            new CabezalesExport($this->filtros($request)),
            'cabezales_' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    // Filtros recibidos como columna[]=valor; se ignora cualquier otra clave
    private function filtros(Request $request): array
    {
        return collect(Cabezal::FILTRABLES)
            ->mapWithKeys(fn($columna) => [$columna => (array) $request->input($columna, [])])
            ->all();
    }
}
