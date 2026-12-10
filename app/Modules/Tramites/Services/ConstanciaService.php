
<?php

namespace App\Modules\Tramites\Services;

use App\Models\Tramite;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ConstanciaService
{
    /**
     * Genera el HTML de vista previa de una constancia.
     *
     * No genera ni guarda un PDF.
     */
    public function previsualizar(
        int $tramiteId,
        User $usuario
    ): string {
        $tramite = $this->obtenerTramite($tramiteId, $usuario);

        $this->validarExpedicion($tramite);

        return $this->generarHtml($tramite);
    }

    /**
     * Genera el PDF de una constancia y guarda
     * su ruta en la columna pdf_ruta.
     *
     * Requiere barryvdh/laravel-dompdf.
     */
    public function generarPdf(
        int $tramiteId,
        User $usuario
    ): string {
        $tramite = $this->obtenerTramite($tramiteId, $usuario);

        $this->validarExpedicion($tramite);

        $html = $this->generarHtml($tramite);

        if (!app()->bound('dompdf.wrapper')) {
            throw new RuntimeException(
                'No está instalado Laravel DomPDF. Instala barryvdh/laravel-dompdf.'
            );
        }

        $directorio = "tramites/{$tramite->id}/constancias";

        $nombreArchivo = preg_replace(
            '/[^A-Za-z0-9_-]/',
            '_',
            $tramite->folio
        ) . '.pdf';

        $ruta = "{$directorio}/{$nombreArchivo}";

        try {
            $pdf = app('dompdf.wrapper');

            $contenidoPdf = $pdf
                ->loadHTML($html, 'UTF-8')
                ->setPaper('letter', 'portrait')
                ->output();

            if (!Storage::disk('local')->put($ruta, $contenidoPdf)) {
                throw new RuntimeException(
                    'No fue posible guardar el PDF de la constancia.'
                );
            }

            $tramite->pdf_ruta = $ruta;
            $tramite->save();

            return $ruta;
        } catch (Throwable $exception) {
            // No eliminar un PDF anterior si la generación
            // o actualización de la ruta falla.
            if (isset($ruta) && Storage::disk('local')->exists($ruta)) {
                Storage::disk('local')->delete($ruta);
            }

            throw $exception;
        }
    }

    /**
     * Obtiene la ruta del PDF generado.
     */
    public function obtenerPdf(
        int $tramiteId,
        User $usuario
    ): string {
        $tramite = $this->obtenerTramite($tramiteId, $usuario);

        if (empty($tramite->pdf_ruta)) {
            throw ValidationException::withMessages([
                'pdf' => 'Este trámite todavía no tiene una constancia PDF generada.',
            ]);
        }

        if (!Storage::disk('local')->exists($tramite->pdf_ruta)) {
            throw ValidationException::withMessages([
                'pdf' => 'El archivo PDF no se encuentra en el almacenamiento.',
            ]);
        }

        return Storage::disk('local')->path($tramite->pdf_ruta);
    }

    /**
     * Obtiene el trámite con toda la información
     * necesaria para construir la constancia.
     */
    private function obtenerTramite(
        int $tramiteId,
        User $usuario
    ): Tramite {
        return Tramite::query()
            ->where('entidad_id', $usuario->entidad_id)
            ->with([
                'entidad',
                'periodo',
                'tipoTramite',
                'plantillaDocumento',
                'habitante.persona',
                'autoridadPeriodo.persona',
            ])
            ->whereKey($tramiteId)
            ->firstOrFail();
    }

    /**
     * Comprueba que el trámite pueda generar
     * una constancia.
     */
    private function validarExpedicion(Tramite $tramite): void
    {
        if (!in_array($tramite->estatus, [
            Tramite::ESTATUS_AUTORIZADO,
            Tramite::ESTATUS_COMPLETADO,
        ], true)) {
            throw ValidationException::withMessages([
                'estatus' => 'El trámite debe estar autorizado o completado para generar su constancia.',
            ]);
        }

        if (
            $tramite->tipoTramite->requiere_pago
            && !$tramite->exento_pago
            && !$tramite->movimiento_caja_id
        ) {
            throw ValidationException::withMessages([
                'pago' => 'El trámite todavía no tiene un pago registrado ni una exención autorizada.',
            ]);
        }

        if (!$tramite->plantillaDocumento) {
            throw ValidationException::withMessages([
                'plantilla_id' => 'El trámite no tiene una plantilla de documento asociada.',
            ]);
        }
    }

    /**
     * Construye el HTML sustituyendo los marcadores
     * de la plantilla por los datos del trámite.
     */
    private function generarHtml(Tramite $tramite): string
    {
        $persona = $tramite->habitante?->persona;

        $autoridad = $tramite->autoridadPeriodo;

        $personaAutoridad = $autoridad?->persona;

        $nombreCompleto = trim(implode(' ', array_filter([
            $persona?->nombres,
            $persona?->apellido_paterno,
            $persona?->apellido_materno,
        ])));

        $nombreAutoridad = trim(implode(' ', array_filter([
            $personaAutoridad?->nombres,
            $personaAutoridad?->apellido_paterno,
            $personaAutoridad?->apellido_materno,
        ])));

        $datosCapturados = $tramite->datos_capturados ?? [];

        if (is_string($datosCapturados)) {
            $datosCapturados = json_decode($datosCapturados, true) ?? [];
        }

        if (!is_array($datosCapturados)) {
            $datosCapturados = [];
        }

        $variables = [
            'folio' => $tramite->folio,
            'nombre' => $nombreCompleto,
            'nombres' => $persona?->nombres,
            'apellido_paterno' => $persona?->apellido_paterno,
            'apellido_materno' => $persona?->apellido_materno,
            'curp' => $persona?->curp,
            'tipo_tramite' => $tramite->tipoTramite?->nombre,
            'descripcion_tramite' => $tramite->tipoTramite?->descripcion,
            'entidad' => $tramite->entidad?->nombre,
            'periodo' => $tramite->periodo?->nombre,
            'fecha_solicitud' => $tramite->fecha_solicitud?->format('d/m/Y'),
            'fecha_actual' => now()->format('d/m/Y'),
            'numero_padron' => $tramite->habitante?->numero_padron,
            'unidad_territorial' => $tramite->habitante?->unidadTerritorial?->nombre,
            'autoridad' => $nombreAutoridad,
            'cargo_autoridad' => $autoridad?->cargo,
            'monto' => number_format((float) $tramite->monto_aplicado, 2),
            'motivo_exencion' => $tramite->motivo_exencion,
        ];

        // Incorporar los campos dinámicos capturados
        // durante la solicitud.
        foreach ($datosCapturados as $clave => $valor) {
            if (!is_string($clave) || !preg_match('/^[a-zA-Z0-9_]+$/', $clave)) {
                continue;
            }

            if (is_array($valor) || is_object($valor)) {
                continue;
            }

            $variables[$clave] = $valor;
        }

        // Escapar los valores para evitar que los datos
        // capturados inyecten HTML en el documento.
        $reemplazos = [];

        foreach ($variables as $clave => $valor) {
            $reemplazos['{{' . $clave . '}}'] = htmlspecialchars(
                (string) ($valor ?? ''),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            );
        }

        $plantilla = $tramite->plantillaDocumento->contenido_html;

        return strtr($plantilla, $reemplazos);
    }
}
