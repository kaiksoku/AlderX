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
     * Reglas de validación
     */
    public function rules(): array
    {
        // Genset que se está editando (null al registrar uno nuevo)
        $genset = $this->route('genset');

        return [

            'gen_numero' => [
                'required',
                'digits:4',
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
            'gen_numero.required' => 'El número de genset es obligatorio.',
            'gen_numero.digits' => 'El número de genset debe tener 4 dígitos.',
            'gen_numero.unique' => 'Este genset ya está registrado.',

            'gen_pulgada.required' => 'Las pulgadas son obligatorias.',
            'gen_pulgada.in' => 'Las pulgadas solo pueden ser 3, 4, 5 o 6.',

            'gen_cuota.required' => 'La cuota es obligatoria.',
            'gen_cuota.in' => 'La cuota solo puede ser 30, 35, 40, 45, 50, 55, 60, 65 o 70.',

            'gen_estado.in' => 'El estado solo puede ser Disponible o Taller.',
        ];
    }
}
