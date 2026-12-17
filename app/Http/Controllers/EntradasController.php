<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMovimientoEntradaRequest;
use App\Models\Genset;
use App\Models\Movimiento;
use App\Models\User;
use App\Services\GuardarMovimientoEntradaService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EntradasController extends Controller
{
    protected GuardarMovimientoEntradaService $guardarService;

    public function __construct(GuardarMovimientoEntradaService $guardarService)
    {
        $this->middleware('auth');
        $this->guardarService = $guardarService;
    }

    /**
     * Mostrar formulario de registro de ingreso
     */
    public function show()
    {
        return view('Operaciones.Entradas.entradascreate', [
            'users' => User::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Busca la salida de una boleta y devuelve sus datos para rellenar el formulario de ingreso
     */
    public function buscarSalida(Request $request)
    {
        $request->validate(['boleta' => 'required|string|max:50']);

        $estado = $this->guardarService->buscarSalida(trim($request->boleta));

        if ($estado['status'] !== 'valido') {
            return response()->json($estado);
        }

        $salida = $estado['salida']->load(['chassis', 'genset1', 'genset2']);

        return response()->json([
            'status' => 'valido',
            'campos' => $this->camposDeSalida($salida),
            'ejes' => (int) ($salida->chassis->chass_ejes ?? 0),
        ]);
    }

    /**
     * Validar que el GENSET existe y no está en taller
     */
    public function validarGenset(Request $request)
    {
        $request->validate(['gen_numero' => ['required', 'regex:' . Genset::FORMATO_FORMULARIO]]);

        $genset = Genset::where('gen_numero', $request->gen_numero)->first();

        if (!$genset) {
            return response()->json(['status' => 'no_existe']);
        }

        if (strtolower($genset->gen_estado) === 'taller') {
            return response()->json(['status' => 'taller']);
        }

        return response()->json([
            'status' => 'valido',
            'id' => $genset->gen_id,
            'ultima_salida' => $this->datosUltimaSalidaGenset($genset->gen_id),
        ]);
    }

    /**
     * Datos con los que salió el genset la última vez, tomados de la posición (1 o 2) que ocupó en esa salida.
     * Sirve cuando el genset regresa en un chassis distinto al que se lo llevó.
     */
    private function datosUltimaSalidaGenset($gensetId): ?array
    {
        $salida = Movimiento::where('mov_tipomovimiento', 'salida')
            ->where(fn($query) => $query->where('mov_genset_1', $gensetId)->orWhere('mov_genset_2', $gensetId))
            ->orderByDesc('mov_id')
            ->first();

        if (!$salida) {
            return null;
        }

        $n = (string) $salida->mov_genset_1 === (string) $gensetId ? 1 : 2;
        $texto = fn($valor) => $valor === null ? '' : (string) $valor;
        $numero = fn($valor) => $valor === null ? '' : (string) (float) $valor;
        $fecha = $salida->{"mov_gensetfecha_$n"};

        return [
            'boleta' => $salida->mov_boleta,
            'pv' => $texto($salida->{"mov_pvgenset_$n"}),
            'fecha_pv' => $fecha ? substr((string) $fecha, 0, 10) : '',
            'horometro' => $numero($salida->{"mov_horometro_salida_$n"}),
            'galones' => $numero($salida->{"mov_gal_salida_$n"}),
            'abastecimiento' => $numero($salida->{"mov_gal_diferencia_$n"}),
            'tanque' => $texto($salida->{"mov_marchamotanque_$n"}),
            'puerta' => $texto($salida->{"mov_marchamopuerta_$n"}),
            'panel_1' => $texto($salida->{"mov_marchamopanel1_$n"}),
            'panel_2' => $texto($salida->{"mov_marchamopanel2_$n"}),
        ];
    }

    /**
     * Guardar un nuevo movimiento de ingreso
     */
    public function store(StoreMovimientoEntradaRequest $request)
    {
        try {
            if (!auth()->user()->recinto) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['recinto' => 'El usuario no tiene recinto asignado']);
            }

            // Un condicionista queda registrado como el condicionista de su propio ingreso
            $datos = $request->validated();
            if (auth()->user()->esCondicionista()) {
                $datos['mov_condicionista'] = auth()->id();
            }
            $resultado = $this->guardarService->guardar($datos);

            return redirect()->route('entradas')
                ->with('mensaje', 'Ingreso creado con éxito, número de boleta: ' . $resultado['boleta']);

        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error al guardar el ingreso: ' . $e->getMessage());
        }
    }

    /**
     * Valores de la salida indexados por el nombre del campo del formulario de ingreso.
     * Los niveles/horómetros de ingreso y la firma se dejan vacíos: los captura el usuario.
     */
    private function camposDeSalida(Movimiento $salida): array
    {
        $texto = fn($valor) => $valor === null ? '' : (string) $valor;
        $fecha = fn($valor) => $valor ? substr((string) $valor, 0, 10) : '';

        // mov_cliente guarda "Cliente, Destino"; el cliente no lleva comas, así que se separa en la primera
        [$cliente, $destino] = array_pad(explode(', ', (string) $salida->mov_cliente, 2), 2, null);
        $campos = [
            'mov_cabezal' => $texto($salida->mov_cabezal),
            'mov_placa_cabezal' => $texto($salida->mov_placacabezal),
            'mov_kilometraje' => $texto($salida->mov_kilometraje),

            'mov_contenedor' => $texto($salida->mov_contenedor),
            'mov_pv_contenedor' => $texto($salida->mov_pvcontenedor),
            'mov_pv_contenedor_fecha' => $fecha($salida->mov_contenedorfecha),
            'mov_naviera' => $texto($salida->mov_naviera),
            'mov_setpoint' => $texto($salida->mov_setpoint),
            'mov_damper' => $texto($salida->mov_damper),
            'mov_sello_contenedor' => $texto($salida->mov_sellocontenedor),

            'mov_contenido' => $texto($salida->mov_contenido),
            'mov_cliente' => $texto($cliente),
            'mov_destino' => $texto($destino),
            'mov_conductor' => $texto($salida->mov_conductor),

            'mov_chassis' => $texto($salida->mov_chassis),
            'chass_numero' => $texto($salida->chassis->chass_numero ?? null),
            'mov_chass_placa' => $texto($salida->mov_placachassis),
            'mov_chass_tipo' => $salida->chassis ? ($salida->chassis->chass_medida ? $salida->chassis->chass_ejes . 'x' . $salida->chassis->chass_medida : (string) $salida->chassis->chass_ejes) : '',
            'mov_pv_chassis' => $texto($salida->mov_pvchassis),
            'mov_fecha_pv_chassis' => $fecha($salida->mov_chassisfecha),
            'mov_hubodometro' => $texto($salida->mov_hubodometro),

            'mov_observaciones' => $texto($salida->mov_observaciones),

            'sin_motor' => $salida->mov_genset_1 === null,
            'toggle_genset_2' => $salida->mov_genset_1 !== null && $salida->mov_genset_2 !== null,
        ];

        // Un condicionista queda fijo como el usuario; quien no lo es elige, por defecto el de la salida
        if (!auth()->user()->esCondicionista()) {
            $campos['mov_condicionista'] = $texto($salida->mov_condicionista);
        }

        foreach (['mov_ch_suspension', 'mov_ch_guardafangos', 'mov_ch_patas', 'mov_ch_luces', 'mov_ch_seguridad',
                  'mov_ch_estructura_general', 'mov_gs_puertas', 'mov_gs_tapon', 'mov_gs_argolla',
                  'mov_gs_blindajes', 'mov_gs_estructura_general'] as $campo) {
            $campos[$campo] = strtolower($texto($salida->$campo));
        }

        for ($i = 1; $i <= 12; $i++) {
            $campos["mov_llanta{$i}_1"] = $texto($salida->{"mov_llanta{$i}_quemado"});
            $campos["mov_llanta{$i}_2"] = $texto($salida->{"mov_llanta{$i}_profundidad"});
            $campos["mov_llanta{$i}_3"] = $texto($salida->{"mov_llanta{$i}_marca"});
        }

        foreach ([1 => '', 2 => '_2'] as $n => $sufijo) {
            $genset = $n === 1 ? $salida->genset1 : $salida->genset2;

            $campos["gen_numero_{$n}"] = $texto($salida->{"mov_genset_$n"});
            $campos["gen_numero_visible_{$n}"] = $texto($genset->gen_numero ?? null);
            $campos["gen_pv{$sufijo}"] = $texto($salida->{"mov_pvgenset_$n"});
            $campos["gen_fecha_pv{$sufijo}"] = $fecha($salida->{"mov_gensetfecha_$n"});
            $campos["gen_horometro_salida{$sufijo}"] = $texto($salida->{"mov_horometro_salida_$n"});
            $campos["gen_horometro_ingreso{$sufijo}"] = '';
            $campos["mov_comb_galones_salida{$sufijo}"] = $texto($salida->{"mov_gal_salida_$n"});
            $campos["mov_comb_carga{$sufijo}"] = $texto($salida->{"mov_gal_diferencia_$n"});
            $campos["mov_comb_nivel_ingreso{$sufijo}"] = '';
            $campos["mov_comb_tanque{$sufijo}"] = $texto($salida->{"mov_marchamotanque_$n"});
            $campos["mov_comb_puerta{$sufijo}"] = $texto($salida->{"mov_marchamopuerta_$n"});
            $campos["mov_comb_panel_1{$sufijo}"] = $texto($salida->{"mov_marchamopanel1_$n"});
            $campos["mov_comb_panel_2{$sufijo}"] = $texto($salida->{"mov_marchamopanel2_$n"});
        }

        return $campos;
    }
}
