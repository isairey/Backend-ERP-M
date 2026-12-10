
<?php

namespace App\Modules\Tramites\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTipoTramiteRequest extends FormRequest
{
    /**
     * Determina si el usuario puede realizar esta solicitud.
     *
     * La autorización se implementará posteriormente
     * mediante el middleware y los permisos correspondientes.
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
            'nombre' => [
                'required',
                'string',
                'max:120',
            ],

            'descripcion' => [
                'nullable',
                'string',
                'max:255',
            ],

            'prefijo_folio' => [
                'required',
                'string',
                'max:15',
                'regex:/^[A-Z0-9]+$/',
            ],

            'costo_base' => [
                'sometimes',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            'requiere_pago' => [
                'sometimes',
                'boolean',
            ],

            'requiere_autorizacion' => [
                'sometimes',
                'boolean',
            ],

            'activo' => [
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
            'nombre.required' => 'El nombre del tipo de trámite es obligatorio.',
            'nombre.string' => 'El nombre debe ser una cadena de texto.',
            'nombre.max' => 'El nombre no puede superar los 120 caracteres.',

            'descripcion.string' => 'La descripción debe ser una cadena de texto.',
            'descripcion.max' => 'La descripción no puede superar los 255 caracteres.',

            'prefijo_folio.required' => 'El prefijo del folio es obligatorio.',
            'prefijo_folio.string' => 'El prefijo debe ser una cadena de texto.',
            'prefijo_folio.max' => 'El prefijo no puede superar los 15 caracteres.',
            'prefijo_folio.regex' => 'El prefijo solo puede contener letras mayúsculas y números.',

            'costo_base.numeric' => 'El costo base debe ser un valor numérico.',
            'costo_base.min' => 'El costo base no puede ser negativo.',
            'costo_base.decimal' => 'El costo base debe tener máximo dos decimales.',

            'requiere_pago.boolean' => 'El campo requiere pago debe ser verdadero o falso.',
            'requiere_autorizacion.boolean' => 'El campo requiere autorización debe ser verdadero o falso.',
            'activo.boolean' => 'El campo activo debe ser verdadero o falso.',
        ];
    }

    /**
     * Nombres personalizados de atributos.
     */
    public function attributes(): array
    {
        return [
            'nombre' => 'nombre del trámite',
            'descripcion' => 'descripción',
            'prefijo_folio' => 'prefijo del folio',
            'costo_base' => 'costo base',
            'requiere_pago' => 'requerimiento de pago',
            'requiere_autorizacion' => 'requerimiento de autorización',
            'activo' => 'estado',
        ];
    }

    /**
     * Normaliza el prefijo antes de validar.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('prefijo_folio') && is_string($this->prefijo_folio)) {
            $this->merge([
                'prefijo_folio' => strtoupper(trim($this->prefijo_folio)),
            ]);
        }

        if ($this->has('nombre') && is_string($this->nombre)) {
            $this->merge([
                'nombre' => trim($this->nombre),
            ]);
        }
    }
}
