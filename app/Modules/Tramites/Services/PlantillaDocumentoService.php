
<?php

namespace App\Modules\Tramites\Services;

use App\Models\PlantillaDocumento;
use App\Models\TipoTramite;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlantillaDocumentoService
{
    /**
     * Lista las plantillas de un tipo de trámite.
     */
    public function listar(
        int $tipoTramiteId,
        User $usuario
    ): Collection {
        $tipoTramite = $this->obtenerTipoTramite(
            $tipoTramiteId,
            $usuario
        );

        return $tipoTramite->plantillas()
            ->with('creadoPor')
            ->orderByDesc('version')
            ->get();
    }

    /**
     * Obtiene una plantilla específica.
     */
    public function obtener(
        int $plantillaId,
        int $tipoTramiteId,
        User $usuario
    ): PlantillaDocumento {
        $tipoTramite = $this->obtenerTipoTramite(
            $tipoTramiteId,
            $usuario
        );

        return $tipoTramite->plantillas()
            ->with('creadoPor')
            ->whereKey($plantillaId)
            ->firstOrFail();
    }

    /**
     * Crea una nueva versión de plantilla.
     *
     * La versión se calcula automáticamente.
     * El usuario creador se obtiene de la sesión autenticada.
     */
    public function crear(
        int $tipoTramiteId,
        array $datos,
        User $usuario
    ): PlantillaDocumento {
        return DB::transaction(function () use (
            $tipoTramiteId,
            $datos,
            $usuario
        ) {
            $tipoTramite = TipoTramite::query()
                ->where('entidad_id', $usuario->entidad_id)
                ->whereKey($tipoTramiteId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$tipoTramite->activo) {
                throw ValidationException::withMessages([
                    'tipo_tramite_id' => 'No se pueden crear plantillas para un tipo de trámite inactivo.',
                ]);
            }

            if (!$usuario->estaActivo()) {
                throw ValidationException::withMessages([
                    'usuario' => 'El usuario no está activo.',
                ]);
            }

            $ultimaVersion = $tipoTramite->plantillas()
                ->max('version');

            $nuevaVersion = ((int) $ultimaVersion) + 1;

            $activa = $datos['activa'] ?? true;

            // Si la nueva plantilla será activa,
            // desactivamos las anteriores.
            if ($activa) {
                $tipoTramite->plantillas()
                    ->where('activa', true)
                    ->update([
                        'activa' => false,
                    ]);
            }

            $plantilla = PlantillaDocumento::create([
                'tipo_tramite_id' => $tipoTramite->id,
                'version' => $nuevaVersion,
                'contenido_html' => $datos['contenido_html'],
                'activa' => $activa,
                'creado_por' => $usuario->id,
            ]);

            return $plantilla->load('creadoPor');
        });
    }

    /**
     * Activa una plantilla y desactiva las demás
     * del mismo tipo de trámite.
     */
    public function activar(
        int $tipoTramiteId,
        int $plantillaId,
        User $usuario
    ): PlantillaDocumento {
        return DB::transaction(function () use (
            $tipoTramiteId,
            $plantillaId,
            $usuario
        ) {
            $tipoTramite = TipoTramite::query()
                ->where('entidad_id', $usuario->entidad_id)
                ->whereKey($tipoTramiteId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$tipoTramite->activo) {
                throw ValidationException::withMessages([
                    'tipo_tramite_id' => 'No se puede activar una plantilla de un tipo de trámite inactivo.',
                ]);
            }

            $plantilla = $tipoTramite->plantillas()
                ->whereKey($plantillaId)
                ->firstOrFail();

            // Desactivar todas las plantillas del tipo.
            $tipoTramite->plantillas()
                ->where('activa', true)
                ->update([
                    'activa' => false,
                ]);

            // Activar la plantilla seleccionada.
            $plantilla->activa = true;
            $plantilla->save();

            return $plantilla->load('creadoPor');
        });
    }

    /**
     * Desactiva una plantilla sin eliminarla.
     */
    public function desactivar(
        int $tipoTramiteId,
        int $plantillaId,
        User $usuario
    ): PlantillaDocumento {
        $tipoTramite = $this->obtenerTipoTramite(
            $tipoTramiteId,
            $usuario
        );

        return DB::transaction(function () use (
            $tipoTramite,
            $plantillaId
        ) {
            $tipoTramite = TipoTramite::query()
                ->whereKey($tipoTramite->id)
                ->lockForUpdate()
                ->firstOrFail();

            $plantilla = $tipoTramite->plantillas()
                ->whereKey($plantillaId)
                ->firstOrFail();

            $plantilla->activa = false;
            $plantilla->save();

            return $plantilla->load('creadoPor');
        });
    }

    /**
     * Comprueba que el tipo de trámite pertenezca
     * a la entidad del usuario autenticado.
     */
    private function obtenerTipoTramite(
        int $tipoTramiteId,
        User $usuario
    ): TipoTramite {
        return TipoTramite::query()
            ->where('entidad_id', $usuario->entidad_id)
            ->whereKey($tipoTramiteId)
            ->firstOrFail();
    }
}
