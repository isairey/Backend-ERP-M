
<?php

namespace App\Modules\Tramites\Services;

use App\Models\AutoridadPeriodo;
use App\Models\Habitante;
use App\Models\MovimientoFinanciero;
use App\Models\PeriodoAdministracion;
use App\Models\TipoTramite;
use App\Models\Tramite;
use App\Models\TramiteHistorialEstado;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class TramiteService
{
    public function __construct(
        private readonly FolioTramiteService $folioTramiteService
    ) {
    }

    /**
     * Lista los trámites de la entidad del usuario.
     *
     * Filtros disponibles:
     * buscar, estatus, tipo_tramite_id,
     * fecha_desde, fecha_hasta.
     */
    public function listar(
        User $usuario,
        array $filtros = [],
        int $porPagina = 15
    ): LengthAwarePaginator {
        $consulta = Tramite::query()
            ->with([
                'tipoTramite',
                'habitante.persona',
                'usuarioRegistro',
            ])
            ->where('entidad_id', $usuario->entidad_id);

        $this->aplicarFiltros($consulta, $filtros);

        return $consulta
            ->orderByDesc('fecha_solicitud')
            ->paginate(max(1, min($porPagina, 100)));
    }

    /**
     * Aplica filtros a la consulta de trámites.
     */
    private function aplicarFiltros(
        Builder $consulta,
        array $filtros
    ): void {
        if (!empty($filtros['buscar'])) {
            $buscar = trim($filtros['buscar']);

            $consulta->where(function (Builder $query) use ($buscar) {
                $query
                    ->where('folio', 'like', "%{$buscar}%")
                    ->orWhereHas('habitante.persona', function (Builder $persona) use ($buscar) {
                        $persona->where(function (Builder $datos) use ($buscar) {
                            $datos
                                ->where('nombres', 'like', "%{$buscar}%")
                                ->orWhere('apellido_paterno', 'like', "%{$buscar}%")
                                ->orWhere('apellido_materno', 'like', "%{$buscar}%")
                                ->orWhere('curp', 'like', "%{$buscar}%");
                        });
                    });
            });
        }

        if (!empty($filtros['estatus'])) {
            $consulta->where('estatus', $filtros['estatus']);
        }

        if (!empty($filtros['tipo_tramite_id'])) {
            $consulta->where(
                'tipo_tramite_id',
                $filtros['tipo_tramite_id']
            );
        }

        if (!empty($filtros['fecha_desde'])) {
            $consulta->whereDate(
                'fecha_solicitud',
                '>=',
                $filtros['fecha_desde']
            );
        }

        if (!empty($filtros['fecha_hasta'])) {
            $consulta->whereDate(
                'fecha_solicitud',
                '<=',
                $filtros['fecha_hasta']
            );
        }
    }

    /**
     * Obtiene un trámite de la entidad del usuario.
     */
    public function obtener(
        int $tramiteId,
        User $usuario
    ): Tramite {
        return Tramite::query()
            ->with([
                'entidad',
                'periodoAdministracion',
                'tipoTramite',
                'plantillaDocumento',
                'habitante.persona',
                'autoridadPeriodo.persona',
                'movimientoFinanciero',
                'usuarioRegistro',
                'usuarioResolucion',
                'evidencias.subidoPor',
                'historial.usuario',
            ])
            ->where('entidad_id', $usuario->entidad_id)
            ->findOrFail($tramiteId);
    }

    /**
     * Registra una nueva solicitud de trámite.
     *
     * La entidad y el usuario se obtienen del usuario autenticado.
     * El folio se genera dentro de la misma transacción.
     */
    public function crear(
        array $datos,
        User $usuario
    ): Tramite {
        return DB::transaction(function () use ($datos, $usuario) {

            $entidadId = (int) $usuario->entidad_id;

            if (!$entidadId || !$usuario->estaActivo()) {
                throw ValidationException::withMessages([
                    'usuario' => 'El usuario no está activo o no tiene una entidad asignada.',
                ]);
            }

            $habitante = Habitante::query()
                ->where('entidad_id', $entidadId)
                ->whereKey($datos['habitante_id'])
                ->lockForUpdate()
                ->first();

            if (!$habitante || !$habitante->puedeSolicitarTramites()) {
                throw ValidationException::withMessages([
                    'habitante_id' => 'El habitante no existe, no pertenece a la entidad o no puede solicitar trámites.',
                ]);
            }

            $tipoTramite = TipoTramite::query()
                ->where('entidad_id', $entidadId)
                ->whereKey($datos['tipo_tramite_id'])
                ->lockForUpdate()
                ->first();

            if (!$tipoTramite || !$tipoTramite->activo) {
                throw ValidationException::withMessages([
                    'tipo_tramite_id' => 'El tipo de trámite no existe o está inactivo.',
                ]);
            }

            $periodo = $this->obtenerPeriodoActivo($entidadId);

            $plantilla = $tipoTramite->plantillaActiva()
                ->orderByDesc('version')
                ->first();

            $folio = $this->folioTramiteService->generar(
                $entidadId,
                $tipoTramite
            );

            $montoAplicado = $tipoTramite->requiere_pago
                ? (float) $tipoTramite->costo_base
                : 0;

            $tramite = Tramite::create([
                'entidad_id' => $entidadId,
                'periodo_id' => $periodo->id,
                'tipo_tramite_id' => $tipoTramite->id,
                'plantilla_id' => $plantilla?->id,
                'habitante_id' => $habitante->id,
                'folio' => $folio,
                'estatus' => 'PENDIENTE',
                'datos_capturados' => $datos['datos_capturados'] ?? null,
                'monto_aplicado' => $montoAplicado,
                'exento_pago' => false,
                'usuario_registro_id' => $usuario->id,
            ]);

            TramiteHistorialEstado::create([
                'tramite_id' => $tramite->id,
                'estatus_anterior' => null,
                'estatus_nuevo' => 'PENDIENTE',
                'usuario_id' => $usuario->id,
                'motivo' => 'Registro inicial del trámite.',
            ]);

            return $tramite->load([
                'tipoTramite',
                'habitante.persona',
                'plantillaDocumento',
                'historial.usuario',
            ]);
        });
    }

    /**
     * Cambia el estatus de un trámite y registra el historial.
     */
    public function cambiarEstatus(
        int $tramiteId,
        array $datos,
        User $usuario
    ): Tramite {
        return DB::transaction(function () use (
            $tramiteId,
            $datos,
            $usuario
        ) {
            $tramite = Tramite::query()
                ->where('entidad_id', $usuario->entidad_id)
                ->whereKey($tramiteId)
                ->lockForUpdate()
                ->firstOrFail();

            $estatusAnterior = $tramite->estatus;
            $estatusNuevo = $datos['estatus'];

            $this->validarTransicion(
                $tramite,
                $estatusNuevo
            );

            $autoridadId = $datos['autoridad_firmante_id'] ?? null;

            if ($autoridadId !== null) {
                $autoridad = AutoridadPeriodo::query()
                    ->where('periodo_id', $tramite->periodo_id)
                    ->whereKey($autoridadId)
                    ->where('activo', true)
                    ->first();

                if (!$autoridad || !$autoridad->estaVigente()) {
                    throw ValidationException::withMessages([
                        'autoridad_firmante_id' => 'La autoridad no pertenece al periodo del trámite o no está vigente.',
                    ]);
                }

                $tramite->autoridad_firmante_id = $autoridad->id;
            }

            if (
                $estatusNuevo === 'AUTORIZADO'
                && $tramite->tipoTramite->requiere_autorizacion
                && !$tramite->autoridad_firmante_id
            ) {
                throw ValidationException::withMessages([
                    'autoridad_firmante_id' => 'Debes asignar una autoridad firmante para autorizar este trámite.',
                ]);
            }

            if ($estatusNuevo === 'COMPLETADO') {
                if (!$tramite->estaPagado()) {
                    throw ValidationException::withMessages([
                        'estatus' => 'No se puede completar el trámite porque el pago está pendiente.',
                    ]);
                }

                if (
                    $tramite->tipoTramite->requiere_autorizacion
                    && $estatusAnterior !== 'AUTORIZADO'
                ) {
                    throw ValidationException::withMessages([
                        'estatus' => 'El trámite debe estar autorizado antes de completarse.',
                    ]);
                }

                if (
                    !$tramite->tipoTramite->requiere_autorizacion
                    && !in_array($estatusAnterior, ['EN_REVISION', 'AUTORIZADO'], true)
                ) {
                    throw ValidationException::withMessages([
                        'estatus' => 'El trámite debe estar en revisión antes de completarse.',
                    ]);
                }
            }

            $tramite->estatus = $estatusNuevo;

            if (in_array($estatusNuevo, [
                'AUTORIZADO',
                'COMPLETADO',
                'RECHAZADO',
                'CANCELADO',
            ], true)) {
                $tramite->usuario_resolucion_id = $usuario->id;
                $tramite->fecha_resolucion = now();
            }

            if (array_key_exists('motivo_resolucion', $datos)) {
                $tramite->motivo_resolucion = $datos['motivo_resolucion'];
            }

            $tramite->save();

            TramiteHistorialEstado::create([
                'tramite_id' => $tramite->id,
                'estatus_anterior' => $estatusAnterior,
                'estatus_nuevo' => $estatusNuevo,
                'usuario_id' => $usuario->id,
                'motivo' => $datos['motivo_resolucion'] ?? null,
            ]);

            return $tramite->load([
                'tipoTramite',
                'habitante.persona',
                'autoridadPeriodo.persona',
                'usuarioResolucion',
                'historial.usuario',
            ]);
        });
    }

    /**
     * Registra el pago o la exención de un trámite.
     *
     * El monto nunca se recibe del cliente:
     * se utiliza el monto histórico guardado en el trámite.
     */
    public function actualizarPago(
        int $tramiteId,
        array $datos,
        User $usuario
    ): Tramite {
        return DB::transaction(function () use (
            $tramiteId,
            $datos,
            $usuario
        ) {
            $tramite = Tramite::query()
                ->where('entidad_id', $usuario->entidad_id)
                ->whereKey($tramiteId)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($tramite->estatus, [
                'COMPLETADO',
                'RECHAZADO',
                'CANCELADO',
            ], true)) {
                throw ValidationException::withMessages([
                    'tramite' => 'No se puede modificar el pago de un trámite finalizado.',
                ]);
            }

            if (!$tramite->tipoTramite->requiere_pago) {
                throw ValidationException::withMessages([
                    'exento_pago' => 'Este tipo de trámite no requiere pago.',
                ]);
            }

            if ($datos['exento_pago']) {
                $tramite->exento_pago = true;
                $tramite->motivo_exencion = $datos['motivo_exencion'];
                $tramite->movimiento_caja_id = null;
            } else {
                $movimiento = MovimientoFinanciero::query()
                    ->where('entidad_id', $tramite->entidad_id)
                    ->whereKey($datos['movimiento_caja_id'])
                    ->first();

                if (
                    !$movimiento
                    || $movimiento->tipo !== 'INGRESO'
                    || $movimiento->estatus !== 'VIGENTE'
                    || (int) $movimiento->habitante_id !== (int) $tramite->habitante_id
                ) {
                    throw ValidationException::withMessages([
                        'movimiento_caja_id' => 'El movimiento debe ser un ingreso vigente de la misma entidad y del habitante que solicita el trámite.',
                    ]);
                }

                if (
                    round((float) $movimiento->monto, 2)
                    !== round((float) $tramite->monto_aplicado, 2)
                ) {
                    throw ValidationException::withMessages([
                        'movimiento_caja_id' => 'El monto del ingreso no coincide con el costo aplicado al trámite.',
                    ]);
                }

                $tramite->exento_pago = false;
                $tramite->motivo_exencion = null;
                $tramite->movimiento_caja_id = $movimiento->id;
            }

            $tramite->save();

            return $tramite->load([
                'tipoTramite',
                'movimientoFinanciero',
                'habitante.persona',
            ]);
        });
    }

    /**
     * Comprueba que el cambio de estatus sea permitido.
     */
    private function validarTransicion(
        Tramite $tramite,
        string $nuevoEstatus
    ): void {
        $transiciones = [
            'PENDIENTE' => [
                'EN_REVISION',
                'RECHAZADO',
                'CANCELADO',
            ],
            'EN_REVISION' => [
                'AUTORIZADO',
                'COMPLETADO',
                'RECHAZADO',
                'CANCELADO',
            ],
            'AUTORIZADO' => [
                'COMPLETADO',
                'CANCELADO',
            ],
            'COMPLETADO' => [],
            'RECHAZADO' => [],
            'CANCELADO' => [],
        ];

        $estatusActual = $tramite->estatus;

        if (
            !isset($transiciones[$estatusActual])
            || !in_array($nuevoEstatus, $transiciones[$estatusActual], true)
        ) {
            throw ValidationException::withMessages([
                'estatus' => "No está permitido cambiar el trámite de {$estatusActual} a {$nuevoEstatus}.",
            ]);
        }
    }

    /**
     * Obtiene el periodo administrativo vigente de la entidad.
     */
    private function obtenerPeriodoActivo(
        int $entidadId
    ): PeriodoAdministracion {
        $periodo = PeriodoAdministracion::query()
            ->where('entidad_id', $entidadId)
            ->where('estatus', 'ACTIVO')
            ->whereDate('fecha_inicio', '<=', today())
            ->whereDate('fecha_fin', '>=', today())
            ->orderByDesc('fecha_inicio')
            ->first();

        if (!$periodo) {
            throw ValidationException::withMessages([
                'periodo_id' => 'La entidad no tiene un periodo administrativo activo y vigente.',
            ]);
        }

        return $periodo;
    }
}
