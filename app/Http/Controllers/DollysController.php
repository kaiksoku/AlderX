<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\DollysExport;
use App\Models\Chassis;
use App\Http\Requests\ValidacionDollys;

// Los dollys se guardan en la tabla chassis con el prefijo DL
class DollysController extends Controller
{
    // Columnas filtrables desde el listado (el tipo de arrastre siempre es DL)
    private const FILTRABLES = [
        'chass_numero',
        'chass_ejes',
        'chass_estado',
    ];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function show(Request $request)
    {
        $dollys = Chassis::dollys()
            ->filtrar($this->filtros($request))
            ->orderBy('chass_numero')
            ->paginate(50)
            ->withQueryString();

        // Valores disponibles en cada columna para los filtros del encabezado
        $opciones = [];
        foreach (self::FILTRABLES as $columna) {
            $opciones[$columna] = Chassis::dollys()
                ->whereNotNull($columna)
                ->distinct()
                ->orderBy($columna)
                ->pluck($columna);
        }

        return view('Dollys.dollysview', compact('dollys', 'opciones'));
    }

    public function exportar(Request $request)
    {
        return Excel::download(
            new DollysExport($this->filtros($request)),
            'dollys_' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    // Filtros recibidos como columna[]=valor; se ignora cualquier otra clave
    private function filtros(Request $request): array
    {
        return collect(self::FILTRABLES)
            ->mapWithKeys(fn($columna) => [$columna => (array) $request->input($columna, [])])
            ->all();
    }

    public function create()
    {
        return view('Dollys.dollyscreate');
    }

    public function store(ValidacionDollys $request)
    {
        try {

            $data = collect($request->validated())->except('chass_digitos')->all();

            Chassis::create($data);

            return redirect()
                ->route('dollys')
                ->with('mensaje', 'Dolly registrado correctamente');

        } catch (\Exception $e) {

            return redirect()
                ->route('dollys.create')
                ->with(
                    'mensaje de error',
                    'Hubo un problema al registrar el dolly. Por favor, intente nuevamente.'
                )
                ->withInput();
        }
    }

    public function edit($id)
    {
        try {

            $dolly = Chassis::dollys()->findOrFail($id);

            return view('Dollys.dollysedit', compact('dolly'));

        } catch (\Exception $e) {

            return redirect()
                ->route('dollys')
                ->with(
                    'mensaje de error',
                    'El dolly que intenta editar no existe o fue eliminado.'
                );
        }
    }

    public function update(ValidacionDollys $request, $id)
    {
        try {

            $dolly = Chassis::dollys()->findOrFail($id);

            $data = collect($request->validated())->except('chass_digitos')->all();

            $dolly->update($data);

            return redirect()
                ->route('dollys')
                ->with('mensaje', 'Dolly actualizado correctamente');

        } catch (\Exception $e) {

            return redirect()
                ->route('dollys.editar', $id)
                ->with(
                    'mensaje de error',
                    'Hubo un problema al actualizar el dolly. Por favor, intente nuevamente.'
                )
                ->withInput();
        }
    }

    public function destroy($id)
    {
        try {

            $dolly = Chassis::dollys()->findOrFail($id);
            $dolly->delete();

            return redirect()
                ->route('dollys')
                ->with('mensaje', 'Dolly eliminado correctamente');

        } catch (\Exception $e) {

            return redirect()
                ->route('dollys')
                ->with(
                    'mensaje de error',
                    'Hubo un problema al eliminar el dolly. Por favor, intente nuevamente.'
                );
        }
    }
}
