<?php

namespace App\Http\Requests;

use App\Models\Cabezal;
use App\Models\Chassis;
use App\Rules\FirmaPiloto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreMovimientoSalidaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    private function chassisTresEjes(): bool
    {
        return Chassis::whereKey($this->input('mov_chassis'))->value('chass_ejes') == 3;
    }

    /**
     * Cabezal de la base de datos al que apunta el código escrito (CA0093), si tiene ese formato
     */
    private function cabezalRegistrado(): ?Cabezal
    {
        $codigo = (string) $this->input('mov_cabezal');

        return preg_match(Cabezal::FORMATO_FORMULARIO, $codigo)
            ? Cabezal::porCodigo($codigo)->first()
            : null;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['mov_cabezal' => strtoupper(trim((string) $this->input('mov_cabezal')))]);

        // La placa y el id de un cabezal registrado siempre se toman de la base de datos;
        // con AGREGADO no hay id y la placa es la escrita a mano
        $cabezal = $this->cabezalRegistrado();
        $this->merge(['mov_cabezal_id' => $cabezal?->cab_id]);
        if ($cabezal) {
            $this->merge(['mov_placa_cabezal' => $cabezal->cab_placas]);
        }

        // Un chassis de 2 ejes solo tiene 8 llantas: se ignoran las llantas 9-12 que lleguen
        if (! $this->chassisTresEjes()) {
            $vacias = [];
            for ($i = 9; $i <= 12; $i++) {
                foreach ([1, 2, 3] as $n) {
                    $vacias["mov_llanta{$i}_{$n}"] = null;
                }
            }
            $this->merge($vacias);
        }

        // Sanitizar y normalizar datos de inspecciones
        $inspections = [
            'mov_ch_suspension', 'mov_ch_guardafangos', 'mov_ch_patas', 
            'mov_ch_luces', 'mov_ch_seguridad', 'mov_ch_estructura_general',
            'mov_gs_puertas', 'mov_gs_tapon', 'mov_gs_argolla', 
            'mov_gs_blindajes', 'mov_gs_estructura_general'
        ];

        foreach ($inspections as $field) {
            $value = $this->input($field);
            // Convertir a minúsculas y limpiar espacios
            if ($value) {
                $this->merge([$field => strtolower(trim($value))]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $conMotor = ! $this->boolean('sin_motor');
        $reqMotor1 = $conMotor ? 'required' : 'nullable';
        $reqMotor2 = ($conMotor && $this->boolean('toggle_genset_2')) ? 'required' : 'nullable';
        // Chassis de 3 ejes usa 12 llantas; de 2 ejes usa 8 y las otras 4 pueden quedar vacías
        $reqLlantasExtra = $this->chassisTresEjes() ? 'required' : 'nullable';

        return [
            'sin_motor' => 'nullable|boolean',
            'toggle_genset_2' => 'nullable|boolean',

            // Datos generales
            'mov_fecha' => 'required|date',
            'mov_hora' => 'nullable|date_format:H:i',
            'mov_cabezal' => ['required', 'string', 'regex:/^(AGREGADO|CA[0-9]{4})$/'],
            'mov_cabezal_id' => 'nullable|integer',
            'mov_placa_cabezal' => 'required|string|max:8|regex:/^C-[0-9]{3}[A-Z]{3}$/',
            'mov_kilometraje' => 'nullable|integer|min:0',

            // Contenedor
            'mov_contenedor' => 'nullable|string|max:11|regex:/^[A-Za-z]{4}[0-9]{7}$/',
            'mov_pv_contenedor' => 'nullable|string|max:255',
            'mov_pv_contenedor_fecha' => 'nullable|date',
            'mov_naviera' => 'nullable|string|max:255',
            'mov_setpoint' => 'nullable|string|max:255',
            'mov_damper' => 'nullable|string|max:255',
            'mov_sello_contenedor' => 'nullable|string|max:255',

            // Comercial
            'mov_contenido' => 'required|string|max:255',
            // Se guardan juntos en mov_cliente ("Cliente, Destino"): 100 + 2 + 150 caben en 255.
            // El cliente no lleva comas para poder separarlo del destino al precargar el ingreso.
            'mov_cliente' => ['nullable', 'string', 'max:100', 'not_regex:/,/'],
            'mov_destino' => 'nullable|string|max:150',
            'mov_conductor' => 'required|string|max:255',
            'firma_piloto' => ['bail', 'required', new FirmaPiloto()],

            // Chassis
            'mov_chassis' => 'required|integer',
            'mov_chass_placa' => 'nullable|string|max:8',
            'mov_pv_chassis' => 'nullable|string|max:255',
            'mov_fecha_pv_chassis' => 'nullable|date',
            'mov_hubodometro' => 'nullable|integer|min:0',

            // Condicionista y digitador
            'mov_condicionista' => 'required|integer|exists:users,id',
            'mov_digitador' => 'nullable|integer|exists:users,id',

            // Genset 1 (obligatorio salvo despacho sin motor)
            'gen_numero_1' => $reqMotor1 . '|integer',
            'gen_pv' => $reqMotor1 . '|string|max:255',
            'gen_fecha_pv' => $reqMotor1 . '|date',
            'gen_horometro_salida' => $reqMotor1 . '|numeric|min:0',
            'gen_horometro_ingreso' => $reqMotor1 . '|numeric|min:0',

            // Genset 2 (obligatorio solo si se agregó segundo genset)
            'gen_numero_2' => $reqMotor2 . '|integer',
            'gen_pv_2' => $reqMotor2 . '|string|max:255',
            'gen_fecha_pv_2' => $reqMotor2 . '|date',
            'gen_horometro_salida_2' => $reqMotor2 . '|numeric|min:0',
            'gen_horometro_ingreso_2' => $reqMotor2 . '|numeric|min:0',

            // Combustible 1
            'mov_comb_galones_salida' => $reqMotor1 . '|numeric|min:0',
            'mov_comb_carga' => 'nullable|numeric|min:0',
            'mov_comb_nivel_ingreso' => $reqMotor1 . '|numeric|min:0',
            'mov_comb_tanque' => $reqMotor1 . '|string|max:255',
            'mov_comb_puerta' => $reqMotor1 . '|string|max:255',
            'mov_comb_panel_1' => $reqMotor1 . '|string|max:255',
            'mov_comb_panel_2' => $reqMotor1 . '|string|max:255',

            // Combustible 2
            'mov_comb_galones_salida_2' => $reqMotor2 . '|numeric|min:0',
            'mov_comb_carga_2' => 'nullable|numeric|min:0',
            'mov_comb_nivel_ingreso_2' => $reqMotor2 . '|numeric|min:0',
            'mov_comb_tanque_2' => $reqMotor2 . '|string|max:255',
            'mov_comb_puerta_2' => $reqMotor2 . '|string|max:255',
            'mov_comb_panel_1_2' => $reqMotor2 . '|string|max:255',
            'mov_comb_panel_2_2' => $reqMotor2 . '|string|max:255',

            // Llantas (1-8 requeridas; 9-12 solo si el chassis es de 3 ejes)
            'mov_llanta1_1' => 'required|integer|min:0',
            'mov_llanta1_2' => 'required|integer|min:0',
            'mov_llanta1_3' => 'required|string|max:255',
            'mov_llanta2_1' => 'required|integer|min:0',
            'mov_llanta2_2' => 'required|integer|min:0',
            'mov_llanta2_3' => 'required|string|max:255',
            'mov_llanta3_1' => 'required|integer|min:0',
            'mov_llanta3_2' => 'required|integer|min:0',
            'mov_llanta3_3' => 'required|string|max:255',
            'mov_llanta4_1' => 'required|integer|min:0',
            'mov_llanta4_2' => 'required|integer|min:0',
            'mov_llanta4_3' => 'required|string|max:255',
            'mov_llanta5_1' => 'required|integer|min:0',
            'mov_llanta5_2' => 'required|integer|min:0',
            'mov_llanta5_3' => 'required|string|max:255',
            'mov_llanta6_1' => 'required|integer|min:0',
            'mov_llanta6_2' => 'required|integer|min:0',
            'mov_llanta6_3' => 'required|string|max:255',
            'mov_llanta7_1' => 'required|integer|min:0',
            'mov_llanta7_2' => 'required|integer|min:0',
            'mov_llanta7_3' => 'required|string|max:255',
            'mov_llanta8_1' => 'required|integer|min:0',
            'mov_llanta8_2' => 'required|integer|min:0',
            'mov_llanta8_3' => 'required|string|max:255',
            'mov_llanta9_1' => $reqLlantasExtra . '|integer|min:0',
            'mov_llanta9_2' => $reqLlantasExtra . '|integer|min:0',
            'mov_llanta9_3' => $reqLlantasExtra . '|string|max:255',
            'mov_llanta10_1' => $reqLlantasExtra . '|integer|min:0',
            'mov_llanta10_2' => $reqLlantasExtra . '|integer|min:0',
            'mov_llanta10_3' => $reqLlantasExtra . '|string|max:255',
            'mov_llanta11_1' => $reqLlantasExtra . '|integer|min:0',
            'mov_llanta11_2' => $reqLlantasExtra . '|integer|min:0',
            'mov_llanta11_3' => $reqLlantasExtra . '|string|max:255',
            'mov_llanta12_1' => $reqLlantasExtra . '|integer|min:0',
            'mov_llanta12_2' => $reqLlantasExtra . '|integer|min:0',
            'mov_llanta12_3' => $reqLlantasExtra . '|string|max:255',

            // Observaciones
            'mov_observaciones' => 'nullable|string|max:5000',

            // Inspecciones Chassis
            'mov_ch_suspension' => 'nullable|in:bueno,malo',
            'mov_ch_guardafangos' => 'nullable|in:bueno,malo',
            'mov_ch_patas' => 'nullable|in:bueno,malo',
            'mov_ch_luces' => 'nullable|in:bueno,malo',
            'mov_ch_seguridad' => 'nullable|in:bueno,malo',
            'mov_ch_estructura_general' => 'nullable|in:bueno,malo',

            // Inspecciones Genset
            'mov_gs_puertas' => $reqMotor1 . '|in:bueno,malo',
            'mov_gs_tapon' => $reqMotor1 . '|in:bueno,malo',
            'mov_gs_argolla' => $reqMotor1 . '|in:bueno,malo',
            'mov_gs_blindajes' => $reqMotor1 . '|in:bueno,malo',
            'mov_gs_estructura_general' => $reqMotor1 . '|in:bueno,malo',
        ];
    }

    /**
     * Un cabezal escrito como CA0093 debe existir y no estar en taller.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validarPlacaDeAgregado($validator);

            if ($validator->errors()->has('mov_cabezal')
                || !preg_match(Cabezal::FORMATO_FORMULARIO, (string) $this->input('mov_cabezal'))) {
                return;
            }

            $cabezal = $this->cabezalRegistrado();

            if (!$cabezal) {
                $validator->errors()->add('mov_cabezal', 'El cabezal no existe en el sistema');
            } elseif ($cabezal->cab_estado === 'Taller') {
                $validator->errors()->add('mov_cabezal', 'El cabezal está en taller');
            }
        });
    }

    /**
     * Un AGREGADO no puede llevar la placa de un cabezal propio: debe escribirse como CAxxxx.
     */
    private function validarPlacaDeAgregado(Validator $validator): void
    {
        if ($this->input('mov_cabezal') !== 'AGREGADO' || $validator->errors()->has('mov_placa_cabezal')) {
            return;
        }

        $propio = Cabezal::where('cab_placas', strtoupper(trim((string) $this->input('mov_placa_cabezal'))))->first();

        if ($propio) {
            $validator->errors()->add(
                'mov_placa_cabezal',
                "La placa {$propio->cab_placas} pertenece al cabezal CA{$propio->cab_numero}; escríbalo como CA{$propio->cab_numero} en lugar de AGREGADO"
            );
        }
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'mov_fecha.required' => 'La fecha es requerida',
            'mov_cabezal.required' => 'El cabezal es requerido',
            'mov_cabezal.regex' => 'El cabezal debe escribirse como CA0093 o la palabra AGREGADO',
            'mov_placa_cabezal.required' => 'La placa del cabezal es requerida',
            'mov_placa_cabezal.regex' => 'El formato de placa debe ser C-123ABC',
            'mov_contenido.required' => 'El contenido del contenedor es requerido',
            'mov_conductor.required' => 'El conductor es requerido',
            'firma_piloto.required' => 'La firma del piloto es requerida',
            'mov_chassis.required' => 'El chassis es requerido',
            'mov_condicionista.required' => 'Debe seleccionar un condicionista',
            'gen_numero_1.required' => 'Debe ingresar un Genset válido o marcar "Despacho sin motor"',
            'gen_numero_2.required' => 'Debe ingresar el segundo Genset o desmarcar "Agregar segundo Genset/Motor"',
        ];
    }
}
