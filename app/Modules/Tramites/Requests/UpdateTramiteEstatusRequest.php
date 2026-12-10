
<?php

namespace App\Modules\Tramites\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTramiteEstatusRequest extends FormRequest
{
    /**
     * Autoriza temporalmente la petición.
     *
     * La autorización real se manejará mediante
     * middleware y políticas de acceso.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación.
     */
    public function rules(): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Nuevo estatus
            |--------------------------------------------------------------------------
            */

            'estatus' => [
                'required',
                'string',
                Rule::in([
                    'PENDIENTE',
                    'EN_REVISION',
                    'AUTORIZADO',
                    'COMPLETADO',
                    'RECHAZADO',
                    'CANCELADO',
                ]),
            ],

            /*
            |--------------------------------------------------------------------------
            | Motivo de resolución
            |--------------------------------------------------------------------------
            */

            'motivo_resolucion' => [
                'nullable',
                'string',
                'max:5000',
                Rule::requiredIf(
                    in_array(
                        $this->input('estatus'),
                        ['RECHAZADO', 'CANCELADO'],
                        true
                    )
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Autoridad firmante
            |--------------------------------------------------------------------------
            */

            'autoridad_firmante_id' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('autoridades_periodo', 'id'),
            ],
        ];
    }

    /**
     * Mensajes personalizados.
     */
    public function messages(): array
    {
        return [
            'estatus.required' =>
                'Debes indicar el nuevo estatus del trámite.',

            'estatus.in' =>
                'El estatus seleccionado no es válido.',

            'motivo_resolucion.required' =>
                'Debes indicar el motivo del rechazo o cancelación.',

            'motivo_resolucion.string' =>
                'El motivo de resolución debe ser texto.',

            'motivo_resolucion.max' =>
                'El motivo de resolución no puede superar los 5000 caracteres.',

            'autoridad_firmante_id.integer' =>
                'El identificador de la autoridad firmante no es válido.',

            'autoridad_firmante_id.exists' =>
                'La autoridad firmante seleccionada no existe.',
        ];
    }

    /**
     * Nombres personalizados de atributos.
     */
    public function attributes(): array
    {
        return [
            'estatus' => 'estatus del trámite',
            'motivo_resolucion' => 'motivo de resolución',
            'autoridad_firmante_id' => 'autoridad firmante',
        ];
    }
}
