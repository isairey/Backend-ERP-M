
<?php

namespace App\Modules\Tramites\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTramitePagoRequest extends FormRequest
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
            | Exención de pago
            |--------------------------------------------------------------------------
            */

            'exento_pago' => [
                'required',
                'boolean',
            ],

            /*
            |--------------------------------------------------------------------------
            | Movimiento financiero
            |--------------------------------------------------------------------------
            */

            'movimiento_caja_id' => [
                'nullable',
                'required_unless:exento_pago,1',
                'prohibited_if:exento_pago,1',
                'integer',
                'min:1',
                Rule::exists('movimientos_financieros', 'id'),
            ],

            /*
            |--------------------------------------------------------------------------
            | Motivo de exención
            |--------------------------------------------------------------------------
            */

            'motivo_exencion' => [
                'nullable',
                Rule::requiredIf(
                    fn () => $this->boolean('exento_pago')
                ),
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * Validaciones adicionales.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /*
                 * Una exención no debe incluir un movimiento de caja.
                 */
                if (
                    $this->boolean('exento_pago') &&
                    $this->filled('movimiento_caja_id')
                ) {
                    $validator->errors()->add(
                        'movimiento_caja_id',
                        'No debes asociar un movimiento financiero cuando el trámite está exento de pago.'
                    );
                }

                /*
                 * Un trámite sin exención debe tener un movimiento.
                 */
                if (
                    !$this->boolean('exento_pago') &&
                    !$this->filled('movimiento_caja_id')
                ) {
                    $validator->errors()->add(
                        'movimiento_caja_id',
                        'Debes seleccionar el movimiento financiero que registra el pago.'
                    );
                }
            },
        ];
    }

    /**
     * Mensajes personalizados.
     */
    public function messages(): array
    {
        return [
            'exento_pago.required' =>
                'Debes indicar si el trámite está exento de pago.',

            'exento_pago.boolean' =>
                'El campo de exención debe ser verdadero o falso.',

            'movimiento_caja_id.required_unless' =>
                'Debes asociar un movimiento financiero cuando el trámite no está exento.',

            'movimiento_caja_id.prohibited_if' =>
                'No puedes asociar un movimiento financiero a un trámite exento.',

            'movimiento_caja_id.integer' =>
                'El identificador del movimiento financiero no es válido.',

            'movimiento_caja_id.exists' =>
                'El movimiento financiero seleccionado no existe.',

            'motivo_exencion.required' =>
                'Debes indicar el motivo de la exención.',

            'motivo_exencion.string' =>
                'El motivo de exención debe ser texto.',

            'motivo_exencion.max' =>
                'El motivo de exención no puede superar los 255 caracteres.',
        ];
    }

    /**
     * Nombres personalizados de atributos.
     */
    public function attributes(): array
    {
        return [
            'exento_pago' => 'exención de pago',
            'movimiento_caja_id' => 'movimiento financiero',
            'motivo_exencion' => 'motivo de exención',
        ];
    }
}
