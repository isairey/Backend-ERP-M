
<?php

namespace App\Modules\Tramites\Services;

use App\Models\Tramite;
use App\Models\TramiteEvidencia;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class TramiteEvidenciaService
{
    /**
     * Lista las evidencias de un trámite.
     */
    public function listar(
        int $tramiteId,
        User $usuario
    ): Collection {
        $tramite = $this->obtenerTramite($tramiteId, $usuario);

        return $tramite->evidencias()
            ->with('subidoPor')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Obtiene una evidencia específica.
     */
    public function obtener(
        int $tramiteId,
        int $evidenciaId,
        User $usuario
    ): TramiteEvidencia {
        $tramite = $this->obtenerTramite($tramiteId, $usuario);

        return $tramite->evidencias()
            ->with('subidoPor')
            ->whereKey($evidenciaId)
            ->firstOrFail();
    }

    /**
     * Sube una evidencia a un trámite.
     */
    public function subir(
        int $tramiteId,
        UploadedFile $archivo,
        User $usuario
    ): TramiteEvidencia {
        $tramite = $this->obtenerTramite($tramiteId, $usuario);

        $this->validarArchivo($archivo);

        $this->validarEstadoTramite($tramite);

        if (!$usuario->estaActivo()) {
            throw ValidationException::withMessages([
                'usuario' => 'El usuario no está activo.',
            ]);
        }

        $ruta = null;

        try {
            // Guardar el archivo en almacenamiento privado.
            $ruta = $archivo->store(
                "tramites/{$tramite->id}/evidencias",
                'local'
            );

            if (!$ruta) {
                throw ValidationException::withMessages([
                    'archivo' => 'No fue posible guardar el archivo.',
                ]);
            }

            $evidencia = DB::transaction(function () use (
                $tramite,
                $archivo,
                $usuario,
                $ruta
            ) {
                // Volver a comprobar el trámite dentro
                // de la operación de base de datos.
                $tramiteBloqueado = Tramite::query()
                    ->where('entidad_id', $usuario->entidad_id)
                    ->whereKey($tramite->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->validarEstadoTramite($tramiteBloqueado);

                return $tramiteBloqueado->evidencias()->create([
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'ruta_archivo' => $ruta,
                    'tipo_mime' => $archivo->getMimeType()
                        ?: 'application/octet-stream',
                    'tamano_bytes' => $archivo->getSize(),
                    'subido_por' => $usuario->id,
                ]);
            });

            return $evidencia->load('subidoPor');
        } catch (Throwable $exception) {
            // Si falla la operación, eliminar el archivo
            // para evitar archivos huérfanos.
            if ($ruta && Storage::disk('local')->exists($ruta)) {
                Storage::disk('local')->delete($ruta);
            }

            throw $exception;
        }
    }

    /**
     * Sube varias evidencias a un mismo trámite.
     *
     * @param array<int, UploadedFile> $archivos
     */
    public function subirVarias(
        int $tramiteId,
        array $archivos,
        User $usuario
    ): Collection {
        if (count($archivos) < 1 || count($archivos) > 10) {
            throw ValidationException::withMessages([
                'evidencias' => 'Debes proporcionar entre 1 y 10 archivos.',
            ]);
        }

        $evidencias = new Collection();

        foreach ($archivos as $archivo) {
            if (!$archivo instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    'evidencias' => 'Todos los elementos deben ser archivos válidos.',
                ]);
            }

            $evidencias->push(
                $this->subir($tramiteId, $archivo, $usuario)
            );
        }

        return $evidencias;
    }

    /**
     * Elimina una evidencia de un trámite.
     */
    public function eliminar(
        int $tramiteId,
        int $evidenciaId,
        User $usuario
    ): bool {
        $tramite = $this->obtenerTramite($tramiteId, $usuario);

        $this->validarEstadoTramite($tramite);

        $evidencia = $tramite->evidencias()
            ->whereKey($evidenciaId)
            ->firstOrFail();

        $ruta = $evidencia->ruta_archivo;

        // Primero eliminar el registro de la base de datos.
        $eliminada = DB::transaction(function () use (
            $tramite,
            $evidenciaId,
            $usuario
        ) {
            $tramiteBloqueado = Tramite::query()
                ->where('entidad_id', $usuario->entidad_id)
                ->whereKey($tramite->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->validarEstadoTramite($tramiteBloqueado);

            return $tramiteBloqueado->evidencias()
                ->whereKey($evidenciaId)
                ->delete() > 0;
        });

        // Después eliminar el archivo físico.
        if ($eliminada && Storage::disk('local')->exists($ruta)) {
            Storage::disk('local')->delete($ruta);
        }

        return $eliminada;
    }

    /**
     * Busca un trámite perteneciente a la entidad
     * del usuario autenticado.
     */
    private function obtenerTramite(
        int $tramiteId,
        User $usuario
    ): Tramite {
        return Tramite::query()
            ->where('entidad_id', $usuario->entidad_id)
            ->whereKey($tramiteId)
            ->firstOrFail();
    }

    /**
     * Valida el formato y tamaño del archivo.
     */
    private function validarArchivo(UploadedFile $archivo): void
    {
        if (!$archivo->isValid()) {
            throw ValidationException::withMessages([
                'archivo' => 'El archivo no se recibió correctamente.',
            ]);
        }

        $mimePermitidos = [
            'application/pdf',
            'image/jpeg',
            'image/png',
        ];

        if (!in_array($archivo->getMimeType(), $mimePermitidos, true)) {
            throw ValidationException::withMessages([
                'archivo' => 'Solo se permiten archivos PDF, JPG, JPEG y PNG.',
            ]);
        }

        // Máximo 10 MB.
        if ($archivo->getSize() > 10 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'archivo' => 'El archivo no puede superar los 10 MB.',
            ]);
        }
    }

    /**
     * Evita modificar evidencias de trámites
     * rechazados o cancelados.
     */
    private function validarEstadoTramite(Tramite $tramite): void
    {
        $estadosBloqueados = [
            Tramite::ESTATUS_RECHAZADO,
            Tramite::ESTATUS_CANCELADO,
        ];

        if (in_array($tramite->estatus, $estadosBloqueados, true)) {
            throw ValidationException::withMessages([
                'tramite' => 'No se pueden modificar evidencias de un trámite rechazado o cancelado.',
            ]);
        }
    }
}
