
<?php

namespace App\Modules\Tramites\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePlantillaDocumentoRequest extends FormRequest
{
    /**
     * Determina si el usuario puede realizar esta solicitud.
     *
     * La autorización se implementará posteriormente
     * mediante middleware y permisos.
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
            'contenido_html' => [
                'required',
                'string',
            ],

            'activa' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * Mensajes personalizados.
     */
    public function messages(): array
    {
        return [
            'contenido_html.required' => 'El contenido de la plantilla es obligatorio.',
            'contenido_html.string' => 'El contenido de la plantilla debe ser texto HTML.',

            'activa.boolean' => 'El estado de la plantilla debe ser verdadero o falso.',
        ];
    }

    /**
     * Nombres personalizados de atributos.
     */
    public function attributes(): array
    {
        return [
            'contenido_html' => 'contenido HTML de la plantilla',
            'activa' => 'estado de la plantilla',
        ];
    }
}
