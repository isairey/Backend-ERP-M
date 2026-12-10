
<?php

namespace App\Modules\Tramites\Services;

use App\Models\Entidad;
use App\Models\TipoTramite;
use App\Models\Tramite;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class FolioTramiteService
{
    /**
     * Genera una vista previa del siguiente folio.
     *
     * Este método no reserva el folio ni crea registros.
     */
    public function previsualizar(
        int $entidadId,
        TipoTramite $tipoTramite
    ): string {
        $this->validarTipoTramite($entidadId, $tipoTramite);

        return $this->calcularSiguienteFolio(
            $entidadId,
            $tipoTramite->prefijo_folio
        );
    }

    /**
     * Genera el siguiente folio para registrar un trámite.
     *
     * IMPORTANTE:
     * Debe ejecutarse dentro de una transacción que también
     * incluya la creación del trámite.
     *
     * El bloqueo de la entidad se mantiene hasta que termine
     * la transacción externa.
     */
    public function generar(
        int $entidadId,
        TipoTramite $tipoTramite
    ): string {
        if (DB::transactionLevel() === 0) {
            throw new LogicException(
                'La generación del folio debe ejecutarse dentro de una transacción.'
            );
        }

        $this->validarTipoTramite($entidadId, $tipoTramite);

        // Bloquea la entidad para evitar que dos solicitudes
        // concurrentes generen el mismo folio.
        $entidad = Entidad::query()
            ->whereKey($entidadId)
            ->lockForUpdate()
            ->first();

        if (!$entidad) {
            throw new InvalidArgumentException(
                'La entidad indicada no existe.'
            );
        }

        return $this->calcularSiguienteFolio(
            $entidadId,
            $tipoTramite->prefijo_folio
        );
    }

    /**
     * Calcula el siguiente folio disponible.
     */
    private function calcularSiguienteFolio(
        int $entidadId,
        string $prefijo
    ): string {
        $anio = now()->year;

        $prefijo = strtoupper(trim($prefijo));

        $base = "{$prefijo}-{$anio}-";

        $folios = Tramite::query()
            ->where('entidad_id', $entidadId)
            ->where('folio', 'like', $base . '%')
            ->pluck('folio');

        $consecutivoMayor = 0;

        foreach ($folios as $folio) {
            if (
                preg_match(
                    '/^' . preg_quote($base, '/') . '(\d+)$/',
                    $folio,
                    $coincidencias
                )
            ) {
                $consecutivoMayor = max(
                    $consecutivoMayor,
                    (int) $coincidencias[1]
                );
            }
        }

        $siguiente = $consecutivoMayor + 1;

        return $base . str_pad(
            (string) $siguiente,
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    /**
     * Comprueba que el tipo de trámite pertenezca a la entidad.
     */
    private function validarTipoTramite(
        int $entidadId,
        TipoTramite $tipoTramite
    ): void {
        if ((int) $tipoTramite->entidad_id !== $entidadId) {
            throw new InvalidArgumentException(
                'El tipo de trámite no pertenece a la entidad indicada.'
            );
        }

        if (!$tipoTramite->activo) {
            throw new InvalidArgumentException(
                'No se pueden generar folios para un tipo de trámite inactivo.'
            );
        }

        if (empty($tipoTramite->prefijo_folio)) {
            throw new InvalidArgumentException(
                'El tipo de trámite no tiene configurado un prefijo de folio.'
            );
        }
    }
}
