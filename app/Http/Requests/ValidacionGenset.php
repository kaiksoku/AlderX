<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ValidacionGenset extends FormRequest
{
    /**
     * Autorizar la solicitud
     */
    public function authorize(): bool
    {
        return true; // el permiso se controla en la ruta
    }

    /**
     * El formulario envía solo los 4 dígitos; el código completo (GS1001) se arma con el prefijo GS.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'gen_numero' => 'GS' . $this->input('gen_digitos'),
        ]);
    }

    /**
     * Reglas de validación
     */
    public function rules(): array
    {
        // Genset que se está editando (null al registrar uno nuevo)
        $genset = $this->route('genset');

        return [

            'gen_digitos' => [
                'required',
                'digits:4'
            ],

            'gen_numero' => [
                Rule::unique('genset', 'gen_numero')->ignore($genset?->gen_id, 'gen_id')
            ],

            'gen_pulgada' => [
                'required',
                'integer',
                'in:3,4,5,6'
            ],

            'gen_cuota' => [
                'required',
                'integer',
                'in:30,35,40,45,50,55,60,65,70'
            ],

            'gen_estado' => [
                'required',
                'in:Disponible,Taller'
            ],

        ];
    }

    /**
     * Mensajes personalizados
     */
    public function messages(): array
    {
        return [
            'gen_digitos.required' => 'El número de genset es obligatorio.',
            'gen_digitos.digits' => 'El número de genset debe tener 4 dígitos.',
            'gen_numero.unique' => 'Este genset ya está registrado.',

            'gen_pulgada.required' => 'Las pulgadas son obligatorias.',
            'gen_pulgada.in' => 'Las pulgadas solo pueden ser 3, 4, 5 o 6.',

            'gen_cuota.required' => 'La cuota es obligatoria.',
            'gen_cuota.in' => 'La cuota solo puede ser 30, 35, 40, 45, 50, 55, 60, 65 o 70.',

            'gen_estado.in' => 'El estado solo puede ser Disponible o Taller.',
        ];
    }
}
