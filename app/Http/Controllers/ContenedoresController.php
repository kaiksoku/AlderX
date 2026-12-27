<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ContenedoresController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    // Solo la parte visual: todavía no hay modelo ni tabla de contenedores
    public function show(Request $request)
    {
        $contenedores = new LengthAwarePaginator([], 0, 50, 1, ['path' => $request->url()]);

        $opciones = [
            'cont_numero' => collect(),
            'cont_naviera' => collect(),
            'cont_medida' => collect(),
            'cont_tipo' => collect(),
        ];

        return view('Contenedores.contenedoresview', compact('contenedores', 'opciones'));
    }
}
