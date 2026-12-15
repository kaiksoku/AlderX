<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ValidacionChassis extends FormRequest
{
    /**
     * Autorizar la solicitud
     */
    public function authorize(): bool
    {
        return true; // luego puedes validar permisos si quieres
    }

    /**
     * Reglas de validación
     */
    public function rules(): array
    {
        // Chassis que se está editando (null al registrar uno nuevo)
        $chassis = $this->route('chassis');
        $idActual = $chassis?->chass_id;

        return [

            'chass_numero' => [
                'required',
                'digits:4',
                Rule::unique('chassis', 'chass_numero')->ignore($idActual, 'chass_id')
            ],

            'chass_placa' => [
                'required',
                'string',
                'max:8',
                Rule::unique('chassis', 'chass_placa')->ignore($idActual, 'chass_id')
            ],

            'chass_ejes' => [
                'required',
                'integer',
                'in:2,3'
            ],

            'chass_medida' => [
                'required',
                'integer',
                'in:20,40'
            ],

            'chass_tipo' => [
                'nullable',
                'in:Ganzo,Plano,Buchaca'
            ],

            'chass_categoria' => [
                'nullable',
                'in:Madre,Normal,Extensible'
            ],

            'chass_estado' => [
                'required',
                'in:Disponible,Taller'
            ],

        ];
    }

    /**
     * Mensajes personalizados (opcional pero recomendado)
     */
    public function messages(): array
    {
        return [
            'chass_numero.required' => 'El número de chassis es obligatorio.',
            'chass_numero.digits' => 'El número de chassis debe tener 4 dígitos.',
            'chass_numero.unique' => 'Este chassis ya está registrado.',

            'chass_placa.required' => 'La placa es obligatoria.',
            'chass_placa.unique' => 'Esta placa ya está registrada.',

            'chass_ejes.in' => 'Los ejes solo pueden ser 2 o 3.',
            'chass_medida.in' => 'La medida solo puede ser 20 o 40.',
            'chass_tipo.in' => 'El tipo solo puede ser Ganzo, Plano o Buchaca.',
            'chass_categoria.in' => 'La categoría solo puede ser Madre, Normal o Extensible.',
            'chass_estado.in' => 'El estado solo puede ser Disponible o Taller.',
        ];
    }
}
