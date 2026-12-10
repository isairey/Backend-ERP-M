
<?php

namespace App\Modules\Tramites\Services;

use App\Models\TipoTramite;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TipoTramiteService
{
    /**
     * Lista los tipos de trámite de la entidad del usuario.
     *
     * Filtros:
     * buscar, activo.
     */
    public function listar(
        User $usuario,
        array $filtros = [],
        int $porPagina = 15
    ): LengthAwarePaginator {
        $consulta = TipoTramite::query()
            ->withCount('tramites')
            ->where('entidad_id', $usuario->entidad_id);

        if (!empty($filtros['buscar'])) {
            $buscar = trim($filtros['buscar']);

            $consulta->where(function (Builder $query) use ($buscar) {
                $query
                    ->where('nombre', 'like', "%{$buscar}%")
                    ->orWhere('descripcion', 'like', "%{$buscar}%")
                    ->orWhere('prefijo_folio', 'like', "%{$buscar}%");
            });
        }

        if (array_key_exists('activo', $filtros)) {
            $consulta->where('activo', (bool) $filtros['activo']);
        }

        return $consulta
            ->orderBy('nombre')
            ->paginate(max(1, min($porPagina, 100)));
    }

    /**
     * Obtiene un tipo de trámite de la entidad del usuario.
     */
    public function obtener(
        int $tipoTramiteId,
        User $usuario
    ): TipoTramite {
        return TipoTramite::query()
            ->with([
                'plantillas' => function ($query) {
                    $query->orderByDesc('version');
                },
            ])
            ->withCount('tramites')
            ->where('entidad_id', $usuario->entidad_id)
            ->findOrFail($tipoTramiteId);
    }

    /**
     * Registra un nuevo tipo de trámite.
     *
     * La entidad se obtiene del usuario autenticado.
     */
    public function crear(
        array $datos,
        User $usuario
    ): TipoTramite {
        return DB::transaction(function () use ($datos, $usuario) {

            $entidadId = (int) $usuario->entidad_id;

            if (!$entidadId || !$usuario->estaActivo()) {
                throw ValidationException::withMessages([
                    'usuario' => 'El usuario no está activo o no tiene una entidad asignada.',
                ]);
            }

            $this->validarNombreUnico(
                $entidadId,
                $datos['nombre']
            );

            $tipoTramite = TipoTramite::create([
                'entidad_id' => $entidadId,
                'nombre' => trim($datos['nombre']),
                'descripcion' => $datos['descripcion'] ?? null,
                'prefijo_folio' => strtoupper(trim($datos['prefijo_folio'])),
                'costo_base' => $datos['costo_base'] ?? 0,
                'requiere_pago' => $datos['requiere_pago'] ?? true,
                'requiere_autorizacion' => $datos['requiere_autorizacion'] ?? false,
                'activo' => $datos['activo'] ?? true,
            ]);

            return $tipoTramite->load('plantillas');
        });
    }

    /**
     * Actualiza un tipo de trámite existente.
     *
     * Solo modifica los campos enviados.
     */
    public function actualizar(
        int $tipoTramiteId,
        array $datos,
        User $usuario
    ): TipoTramite {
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

            if (array_key_exists('nombre', $datos)) {
                $this->validarNombreUnico(
                    (int) $usuario->entidad_id,
                    $datos['nombre'],
                    $tipoTramite->id
                );
            }

            $camposPermitidos = [
                'nombre',
                'descripcion',
                'prefijo_folio',
                'costo_base',
                'requiere_pago',
                'requiere_autorizacion',
                'activo',
            ];

            $actualizacion = [];

            foreach ($camposPermitidos as $campo) {
                if (array_key_exists($campo, $datos)) {
                    $actualizacion[$campo] = $datos[$campo];
                }
            }

            if (isset($actualizacion['nombre'])) {
                $actualizacion['nombre'] = trim(
                    $actualizacion['nombre']
                );
            }

            if (isset($actualizacion['prefijo_folio'])) {
                $actualizacion['prefijo_folio'] = strtoupper(
                    trim($actualizacion['prefijo_folio'])
                );
            }

            $tipoTramite->fill($actualizacion);
            $tipoTramite->save();

            return $tipoTramite->load('plantillas');
        });
    }

    /**
     * Activa o desactiva un tipo de trámite.
     */
    public function cambiarEstado(
        int $tipoTramiteId,
        bool $activo,
        User $usuario
    ): TipoTramite {
        return DB::transaction(function () use (
            $tipoTramiteId,
            $activo,
            $usuario
        ) {
            $tipoTramite = TipoTramite::query()
                ->where('entidad_id', $usuario->entidad_id)
                ->whereKey($tipoTramiteId)
                ->lockForUpdate()
                ->firstOrFail();

            $tipoTramite->activo = $activo;
            $tipoTramite->save();

            return $tipoTramite;
        });
    }

    /**
     * Comprueba que el nombre no esté registrado
     * en otro tipo de trámite de la misma entidad.
     */
    private function validarNombreUnico(
        int $entidadId,
        string $nombre,
        ?int $exceptoId = null
    ): void {
        $consulta = TipoTramite::query()
            ->where('entidad_id', $entidadId)
            ->whereRaw('LOWER(nombre) = ?', [
                mb_strtolower(trim($nombre)),
            ]);

        if ($exceptoId !== null) {
            $consulta->where('id', '<>', $exceptoId);
        }

        if ($consulta->exists()) {
            throw ValidationException::withMessages([
                'nombre' => 'Ya existe un tipo de trámite con ese nombre en esta entidad.',
            ]);
        }
    }
}
