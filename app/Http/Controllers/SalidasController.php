<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cabezal;
use App\Models\Chassis;
use App\Models\Genset;
use App\Models\User;
use App\Models\Movimiento;
use App\Http\Requests\StoreMovimientoSalidaRequest;
use App\Services\GuardarMovimientoSalidaService;
use App\Services\TicketNumberService;
use Illuminate\Validation\ValidationException;
use Exception;

class SalidasController extends Controller
{
    protected GuardarMovimientoSalidaService $guardarService;

    public function __construct(GuardarMovimientoSalidaService $guardarService)
    {
        $this->middleware('auth');
        $this->guardarService = $guardarService;
    }

    /**
     * Mostrar formulario de registro de salida
     */
    public function show()
    {
        $chassis = Chassis::orderBy('chass_numero')->pluck('chass_numero');
        $users = User::orderBy('name')->pluck('name', 'id');
        return view('operaciones.salidas.salidascreate', compact('chassis', 'users'));
    }

    /**
     * Validar que el CHASSIS existe y está disponible
     */
    public function validarChassis(Request $request)
    {
        $request->validate([
            'chass_numero' => ['required', 'regex:' . Chassis::FORMATO_FORMULARIO]
        ]);

        $chassis = Chassis::where('chass_numero', $request->chass_numero)->first();

        if (!$chassis) {
            return response()->json([
                'status' => 'no_existe'
            ]);
        }

        if ($chassis->chass_estado === 'Taller') {
            return response()->json([
                'status' => 'taller'
            ]);
        }

        return response()->json([
            'status' => 'valido',
            'placa'  => $chassis->chass_placa,
            'tipo'   => $chassis->chass_medida ? $chassis->chass_ejes . 'x' . $chassis->chass_medida : (string) $chassis->chass_ejes,
            'ejes'   => (int) $chassis->chass_ejes,
            'id'     => $chassis->chass_id
        ]);
    }

    /**
     * Validar que el CABEZAL (formato CA0093) existe y está disponible
     */
    public function validarCabezal(Request $request)
    {
        $request->validate([
            'cabezal' => ['required', 'regex:' . Cabezal::FORMATO_FORMULARIO]
        ]);

        $cabezal = Cabezal::porCodigo($request->cabezal)->first();

        if (!$cabezal) {
            return response()->json([
                'status' => 'no_existe'
            ]);
        }

        if ($cabezal->cab_estado === 'Taller') {
            return response()->json([
                'status' => 'taller'
            ]);
        }

        return response()->json([
            'status' => 'valido',
            'placa'  => $cabezal->cab_placas
        ]);
    }

    /**
     * Validar que la placa escrita para un AGREGADO no sea la de un cabezal registrado
     */
    public function validarPlacaAgregado(Request $request)
    {
        $request->validate([
            'placa' => ['required', 'regex:/^C-[0-9]{3}[A-Z]{3}$/']
        ]);

        $cabezal = Cabezal::where('cab_placas', $request->placa)->first();

        if ($cabezal) {
            return response()->json([
                'status' => 'es_cabezal',
                'codigo' => 'CA' . $cabezal->cab_numero
            ]);
        }

        return response()->json([
            'status' => 'libre'
        ]);
    }

    /**
     * Validar que el GENSET existe y está disponible
     */
    public function validarGenset(Request $request)
    {
        $request->validate([
            'gen_numero' => ['required', 'regex:' . Genset::FORMATO_FORMULARIO]
        ]);

        $genset = Genset::where('gen_numero', $request->gen_numero)->first();

        if (!$genset) {
            return response()->json([
                'status' => 'no_existe'
            ]);
        }

        if (strtolower($genset->gen_estado) === 'taller') {
            return response()->json([
                'status' => 'taller'
            ]);
        }

        $estado = $this->guardarService->obtenerEstadoIngresoGenset($genset->gen_id, auth()->user()->recinto);
        if (!in_array($estado['status'], ['valido', 'sin_movimientos'], true)) {
            return response()->json($estado);
        }

        $respuesta = [
            'status' => 'valido',
            'id'     => $genset->gen_id,
            'sin_movimientos' => $estado['status'] === 'sin_movimientos',
        ];

        if (isset($estado['movimiento'])) {
            $respuesta['ultimo_ingreso'] = $this->datosIngresoGenset($estado['movimiento'], $genset->gen_id);
        }

        return response()->json($respuesta);
    }

    /**
     * Datos con los que el genset ingresó, tomados de la posición (1 o 2) que ocupó en ese ingreso
     */
    private function datosIngresoGenset(object $movimiento, $gensetId): array
    {
        $n = (string) $movimiento->mov_genset_1 === (string) $gensetId ? 1 : 2;
        $numero = fn($valor) => $valor === null ? null : (float) $valor;
        $galIngreso = $movimiento->{"mov_gal_ingreso_$n"};
        $abastecimiento = $movimiento->{"mov_gal_diferencia_$n"};

        return [
            'pv'          => $movimiento->{"mov_pvgenset_$n"},
            'fecha_pv'    => $movimiento->{"mov_gensetfecha_$n"}
                ? substr((string) $movimiento->{"mov_gensetfecha_$n"}, 0, 10)
                : null,
            'horometro'   => $numero($movimiento->{"mov_horometro_ingreso_$n"}),
            // Nivel con el que quedó el genset: lo que traía más lo que se le abasteció en el ingreso
            'gal_ingreso' => $galIngreso === null && $abastecimiento === null
                ? null
                : (float) $galIngreso + (float) $abastecimiento,
            'boleta'      => $movimiento->mov_boleta,
        ];
    }

    /**
     * Obtener el último ingreso del chassis al recinto actual
     * Pre-llena datos en el formulario de salida
     */
    public function obtenerUltimoIngresoChassis(Request $request)
    {
        $request->validate([
            'chass_numero' => ['required', 'regex:' . Chassis::FORMATO_FORMULARIO]
        ]);

        // Buscar el chassis por número para obtener su ID
        $chassis = Chassis::where('chass_numero', $request->chass_numero)->first();

        if (!$chassis) {
            return response()->json([
                'status' => 'chassis_no_existe',
                'mensaje' => 'El chassis no existe en el sistema'
            ]);
        }

        $estado = $this->guardarService->obtenerEstadoIngreso($chassis->chass_id, auth()->user()->recinto);

        if ($estado['status'] !== 'valido') {
            return response()->json($estado);
        }

        $ultimoMovimiento = $estado['movimiento'];
        // Si llegamos aquí, tenemos un ingreso válido del mismo recinto
        // Contar cuántas llantas tiene registradas
        $llantas = [];
        $cantidadLlantas = 0;
        
        for ($i = 1; $i <= 12; $i++) {
            $quemadoField = "mov_llanta{$i}_quemado";
            $profundidadField = "mov_llanta{$i}_profundidad";
            $marcaField = "mov_llanta{$i}_marca";

            if (!empty($ultimoMovimiento->$quemadoField) || 
                !empty($ultimoMovimiento->$profundidadField) || 
                !empty($ultimoMovimiento->$marcaField)) {
                $cantidadLlantas = $i;
                $llantas[$i] = [
                    'quemado' => $ultimoMovimiento->$quemadoField ?? '',
                    'profundidad' => $ultimoMovimiento->$profundidadField ?? '',
                    'marca' => $ultimoMovimiento->$marcaField ?? ''
                ];
            }
        }

        return response()->json([
            'status' => 'valido',
            'pv_chassis' => $ultimoMovimiento->mov_pvchassis,
            'hubodometro' => $ultimoMovimiento->mov_hubodometro,
            'cantidad_llantas' => $cantidadLlantas,
            'llantas' => $llantas,
            'boleta_ingreso' => $ultimoMovimiento->mov_boleta
        ]);
    }

    public function create()
    {
        //
    }

    /**
     * Guardar un nuevo movimiento de salida
     * 
     * @param StoreMovimientoSalidaRequest $request Datos validados del formulario
     * @return \Illuminate\Http\RedirectResponse Redirección con mensaje de éxito o error
     */
    public function store(StoreMovimientoSalidaRequest $request)
    {
        try {
            // Validar que el usuario tiene recinto asignado
            if (!auth()->user()->recinto) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['recinto' => 'El usuario no tiene recinto asignado']);
            }

            // Guardar movimiento usando el servicio
            // Un condicionista queda registrado como el condicionista de su propia salida
            $datos = $request->validated();
            if (auth()->user()->esCondicionista()) {
                $datos['mov_condicionista'] = auth()->id();
            }
            $resultado = $this->guardarService->guardar($datos);

            // Redirección con mensaje de éxito
            return redirect()->route('salidas')
                ->with('mensaje', 'Salida creada con éxito, número de boleta: ' . $resultado['boleta']);

        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {
            // Redirección con mensaje de error
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error al guardar la salida: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show_resource(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
