<?php

namespace App\Http\Requests;

/**
 * Validación del ingreso: mismos datos que la salida, más la boleta de la salida que se está cerrando
 */
class StoreMovimientoEntradaRequest extends StoreMovimientoSalidaRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'mov_boleta' => ['required', 'string', 'regex:/^[0-9]{4}-[0-9]{7}$/'],
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'mov_boleta.required' => 'La boleta de salida es requerida',
            'mov_boleta.regex' => 'El formato de la boleta debe ser AAAA-0000000',
            'gen_numero_1.required' => 'Debe ingresar un Genset válido o marcar "Ingreso sin motor"',
        ]);
    }
}
