
<?php

namespace App\Modules\Tramites\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTramiteRequest extends FormRequest
{
    /**
     * Determina si el usuario puede realizar esta petición.
     *
     * La autorización se conectará al middleware
     * correspondiente cuando se defina la autenticación.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepara los datos antes de validarlos.
     *
     * Permite recibir datos_capturados como JSON
     * cuando se envía mediante multipart/form-data.
     */
    protected function prepareForValidation(): void
    {
        $datos = $this->input('datos_capturados');

        if (is_string($datos) && $datos !== '') {
            $datosDecodificados = json_decode($datos, true);

            if (
                json_last_error() === JSON_ERROR_NONE &&
                is_array($datosDecodificados)
            ) {
                $this->merge([
                    'datos_capturados' => $datosDecodificados,
                ]);
            }
        }
    }

    /**
     * Reglas de validación.
     */
    public function rules(): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Habitante
            |--------------------------------------------------------------------------
            */

            'habitante_id' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('habitantes', 'id'),
            ],

            /*
            |--------------------------------------------------------------------------
            | Tipo de trámite
            |--------------------------------------------------------------------------
            */

            'tipo_tramite_id' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('tipos_tramite', 'id'),
            ],

            /*
            |--------------------------------------------------------------------------
            | Datos adicionales del trámite
            |--------------------------------------------------------------------------
            */

            'datos_capturados' => [
                'nullable',
                'array',
            ],

            /*
            |--------------------------------------------------------------------------
            | Evidencias y documentos adjuntos
            |--------------------------------------------------------------------------
            */

            'evidencias' => [
                'nullable',
                'array',
                'max:10',
            ],

            'evidencias.*' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],
        ];
    }

    /**
     * Mensajes personalizados.
     */
    public function messages(): array
    {
        return [
            'habitante_id.required' =>
                'Debes seleccionar un habitante.',

            'habitante_id.integer' =>
                'El identificador del habitante no es válido.',

            'habitante_id.exists' =>
                'El habitante seleccionado no existe.',

            'tipo_tramite_id.required' =>
                'Debes seleccionar un tipo de trámite.',

            'tipo_tramite_id.integer' =>
                'El identificador del tipo de trámite no es válido.',

            'tipo_tramite_id.exists' =>
                'El tipo de trámite seleccionado no existe.',

            'datos_capturados.array' =>
                'Los datos adicionales deben tener un formato válido.',

            'evidencias.array' =>
                'Las evidencias deben enviarse como una lista de archivos.',

            'evidencias.max' =>
                'No puedes adjuntar más de 10 evidencias.',

            'evidencias.*.required' =>
                'Cada evidencia debe contener un archivo.',

            'evidencias.*.file' =>
                'Una de las evidencias no es un archivo válido.',

            'evidencias.*.mimes' =>
                'Las evidencias solamente pueden ser PDF, JPG, JPEG o PNG.',

            'evidencias.*.max' =>
                'Cada evidencia no puede superar los 10 MB.',
        ];
    }

    /**
     * Nombres personalizados de los atributos.
     */
    public function attributes(): array
    {
        return [
            'habitante_id' => 'habitante',
            'tipo_tramite_id' => 'tipo de trámite',
            'datos_capturados' => 'datos adicionales',
            'evidencias' => 'evidencias',
            'evidencias.*' => 'archivo de evidencia',
        ];
    }
}
