<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ChassisExport;
use App\Models\Chassis;
use App\Http\Requests\ValidacionChassis;

class ChassisController extends Controller
{
    
    public function __construct()
    {
        $this->middleware('auth');
    }

public function show(Request $request)
{
    $chassis = Chassis::query()
        ->filtrar($this->filtros($request))
        ->orderBy('chass_numero')
        ->paginate(50)
        ->withQueryString();

    // Valores disponibles en cada columna para los filtros del encabezado
    $opciones = [];
    foreach (Chassis::FILTRABLES as $columna) {
        $opciones[$columna] = Chassis::query()
            ->whereNotNull($columna)
            ->distinct()
            ->orderBy($columna)
            ->pluck($columna);
    }

    return view('chassis.chassisview', compact('chassis', 'opciones'));
}

public function exportar(Request $request)
{
    return Excel::download(
        new ChassisExport($this->filtros($request)),
        'chassis_' . now()->format('Y-m-d') . '.xlsx'
    );
}

// Filtros recibidos como columna[]=valor; se ignora cualquier otra clave
private function filtros(Request $request): array
{
    return collect(Chassis::FILTRABLES)
        ->mapWithKeys(fn($columna) => [$columna => (array) $request->input($columna, [])])
        ->all();
}


public function create()
{
    return view('chassis.chassiscreate');
}


public function store(ValidacionChassis $request)
{
    try {

        $data = collect($request->validated())->except('chass_digitos')->all();

        Chassis::create($data);

        return redirect()
            ->route('chassis')
            ->with('mensaje', 'Chassis registrado correctamente');

    } catch (\Exception $e) {

        return redirect()
            ->route('chassis.create')
            ->with(
                'mensaje de error',
                'Hubo un problema al registrar el chassis. Por favor, intente nuevamente.'
            )
            ->withInput();
    }
}


public function edit($id)
{
    try {

        $chassis = Chassis::findOrFail($id);

        return view('chassis.chassisedit', compact('chassis'));

    } catch (\Exception $e) {

        return redirect()
            ->route('chassis')
            ->with(
                'mensaje de error',
                'El chassis que intenta editar no existe o fue eliminado.'
            );
    }
}



public function update(ValidacionChassis $request, Chassis $chassis)
{
    try {

        $data = collect($request->validated())->except('chass_digitos')->all();

        $chassis->update($data);

        return redirect()
            ->route('chassis')
            ->with('mensaje', 'Chassis actualizado correctamente');

    } catch (\Exception $e) {

        return redirect()
            ->route('chassis.editar', $chassis->chass_id)
            ->with(
                'mensaje de error',
                'Hubo un problema al actualizar el chassis. Por favor, intente nuevamente.'
            )
            ->withInput();
    }
}

public function destroy($id)
{
    try {

        $chassis = Chassis::findOrFail($id);
        $chassis->delete();

        return redirect()
            ->route('chassis')
            ->with('mensaje', 'Chassis eliminado correctamente');

    } catch (\Exception $e) {

        return redirect()
            ->route('chassis')
            ->with(
                'mensaje de error',
                'Hubo un problema al eliminar el chassis. Por favor, intente nuevamente.'
            );
    }
}


}

