<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ValidacionDollys extends FormRequest
{
    /**
     * Autorizar la solicitud
     */
    public function authorize(): bool
    {
        return true; // luego puedes validar permisos si quieres
    }

    /**
     * El formulario envía solo los 4 dígitos; el código completo (DL1001) se arma
     * con el prefijo DL, que es el de los dollys.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'chass_arrastre' => 'DL',
            'chass_numero' => 'DL' . $this->input('chass_digitos'),
        ]);
    }

    /**
     * Reglas de validación
     */
    public function rules(): array
    {
        // Id del dolly que se está editando (null al registrar uno nuevo)
        $idActual = $this->route('id');

        return [

            'chass_digitos' => [
                'required',
                'digits:4'
            ],

            'chass_arrastre' => [
                'required',
                'in:DL'
            ],

            'chass_numero' => [
                Rule::unique('chassis', 'chass_numero')->ignore($idActual, 'chass_id')
            ],

            // El dolly no usa placa, medida, tipo ni categoría

            'chass_ejes' => [
                'required',
                'integer',
                'in:2,3'
            ],

            'chass_estado' => [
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
            'chass_digitos.required' => 'El número de dolly es obligatorio.',
            'chass_digitos.digits' => 'El número de dolly debe tener 4 dígitos.',
            'chass_numero.unique' => 'Este dolly ya está registrado.',

            'chass_ejes.in' => 'Los ejes solo pueden ser 2 o 3.',
            'chass_estado.in' => 'El estado solo puede ser Disponible o Taller.',
        ];
    }
}
