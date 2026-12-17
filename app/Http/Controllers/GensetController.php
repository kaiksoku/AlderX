<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\GensetExport;
use App\Models\Genset;
use App\Http\Requests\ValidacionGenset;

class GensetController extends Controller
{

public function __construct()
    {
        $this->middleware('auth');
    }

    public function show(Request $request)
{
    $genset = Genset::query()
        ->filtrar($this->filtros($request))
        ->orderBy('gen_numero')
        ->paginate(50)
        ->withQueryString();

    // Valores disponibles en cada columna para los filtros del encabezado
    $opciones = [];
    foreach (Genset::FILTRABLES as $columna) {
        $opciones[$columna] = Genset::query()
            ->whereNotNull($columna)
            ->distinct()
            ->orderBy($columna)
            ->pluck($columna);
    }

    return view('genset.gensetview', compact('genset', 'opciones'));
}

public function exportar(Request $request)
{
    return Excel::download(
        new GensetExport($this->filtros($request)),
        'genset_' . now()->format('Y-m-d') . '.xlsx'
    );
}

// Filtros recibidos como columna[]=valor; se ignora cualquier otra clave
private function filtros(Request $request): array
{
    return collect(Genset::FILTRABLES)
        ->mapWithKeys(fn($columna) => [$columna => (array) $request->input($columna, [])])
        ->all();
}


public function create()
{
    return view('genset.gensetcreate');
}


public function store(ValidacionGenset $request)
{
    try {

        $data = collect($request->validated())->except('gen_digitos')->all();

        Genset::create($data);

        return redirect()
            ->route('genset')
            ->with('mensaje', 'Genset registrado correctamente');

    } catch (\Exception $e) {

        return redirect()
            ->route('genset.create')
            ->with(
                'mensaje de error',
                'Hubo un problema al registrar el genset. Por favor, intente nuevamente.'
            )
            ->withInput();
    }
}


    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        try {

            $genset = Genset::findOrFail($id);

            return view('genset.gensetedit', compact('genset'));

        } catch (\Exception $e) {

            return redirect()
                ->route('genset')
                ->with(
                    'mensaje de error',
                    'El genset que intenta editar no existe o fue eliminado.'
                );
        }
    }

    public function update(ValidacionGenset $request, Genset $genset)
    {
        try {

            $data = collect($request->validated())->except('gen_digitos')->all();

            $genset->update($data);

            return redirect()
                ->route('genset')
                ->with('mensaje', 'Genset actualizado correctamente');

        } catch (\Exception $e) {

            return redirect()
                ->route('genset.editar', $genset->gen_id)
                ->with(
                    'mensaje de error',
                    'Hubo un problema al actualizar el genset. Por favor, intente nuevamente.'
                )
                ->withInput();
        }
    }

    public function destroy($id)
    {
        try {

            $genset = Genset::findOrFail($id);
            $genset->delete();

            return redirect()
                ->route('genset')
                ->with('mensaje', 'Genset eliminado correctamente');

        } catch (\Exception $e) {

            return redirect()
                ->route('genset')
                ->with(
                    'mensaje de error',
                    'Hubo un problema al eliminar el genset. Por favor, intente nuevamente.'
                );
        }
    }
}
