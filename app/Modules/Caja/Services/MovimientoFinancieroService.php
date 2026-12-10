<?php

namespace App\Modules\Caja\Services;

use App\Models\MovimientoFinanciero;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class MovimientoFinancieroService
{
    /**
     * Listar movimientos financieros de la entidad del usuario.
     */
    public function listar(
        User $usuario,
        array $filtros = [],
        int $porPagina = 15
    ): LengthAwarePaginator {
        $this->validarUsuario($usuario);

        $query = MovimientoFinanciero::query()
            ->deEntidad((int) $usuario->entidad_id)
            ->with([
                'periodo',
                'concepto',
                'metodoPago',
                'habitante.persona',
            ]);

        // Filtrar por tipo.
        if (!empty($filtros['tipo'])) {
            $tipo = strtoupper(trim($filtros['tipo']));

            if (!MovimientoFinanciero::esTipoValido($tipo)) {
                throw ValidationException::withMessages([
                    'tipo' => 'El tipo de movimiento no es válido.',
                ]);
            }

            $query->where('tipo', $tipo);
        }

        // Filtrar por estatus.
        if (!empty($filtros['estatus'])) {
            $estatus = strtoupper(trim($filtros['estatus']));

            if (!MovimientoFinanciero::esEstatusValido($estatus)) {
                throw ValidationException::withMessages([
                    'estatus' => 'El estatus del movimiento no es válido.',
                ]);
            }

            $query->where('estatus', $estatus);
        }

        // Filtrar por periodo administrativo.
        if (!empty($filtros['periodo_id'])) {
            $query->dePeriodo((int) $filtros['periodo_id']);
        }

        // Filtrar por habitante.
        if (!empty($filtros['habitante_id'])) {
            $query->deHabitante((int) $filtros['habitante_id']);
        }

        // Filtrar por concepto financiero.
        if (!empty($filtros['concepto_id'])) {
            $query->where(
                'concepto_id',
                (int) $filtros['concepto_id']
            );
        }

        // Filtrar por rango de fechas.
        if (!empty($filtros['fecha_desde'])) {
            $query->whereDate(
                'fecha_movimiento',
                '>=',
                $filtros['fecha_desde']
            );
        }

        if (!empty($filtros['fecha_hasta'])) {
            $query->whereDate(
                'fecha_movimiento',
                '<=',
                $filtros['fecha_hasta']
            );
        }

        // Buscar por folio, referencia o descripción.
        if (!empty($filtros['buscar'])) {
            $termino = trim($filtros['buscar']);

            $query->where(function ($consulta) use ($termino) {
                $consulta
                    ->where('folio_recibo', 'LIKE', "%{$termino}%")
                    ->orWhere('referencia_pago', 'LIKE', "%{$termino}%")
                    ->orWhere('descripcion', 'LIKE', "%{$termino}%");
            });
        }

        return $query
            ->orderByDesc('fecha_movimiento')
            ->orderByDesc('id')
            ->paginate(max(1, min($porPagina, 100)));
    }

    /**
     * Listar únicamente ingresos vigentes.
     */
    public function listarIngresosVigentes(
        User $usuario,
        array $filtros = [],
        int $porPagina = 15
    ): LengthAwarePaginator {
        $filtros['tipo'] = MovimientoFinanciero::TIPO_INGRESO;
        $filtros['estatus'] = MovimientoFinanciero::ESTATUS_VIGENTE;

        return $this->listar(
            $usuario,
            $filtros,
            $porPagina
        );
    }

    /**
     * Obtener un movimiento financiero por ID.
     */
    public function obtener(
        int $movimientoId,
        User $usuario
    ): MovimientoFinanciero {
        $this->validarUsuario($usuario);

        return MovimientoFinanciero::query()
            ->deEntidad((int) $usuario->entidad_id)
            ->with([
                'entidad',
                'periodo',
                'corteCaja',
                'concepto',
                'metodoPago',
                'habitante.persona',
                'obra',
                'movimientoOrigen',
                'usuarioRegistro',
                'comprobantes',
                'ajustesAuditoria',
                'tramites',
            ])
            ->findOrFail($movimientoId);
    }

    /**
     * Validar usuario y entidad.
     */
    private function validarUsuario(User $usuario): void
    {
        if (!$usuario->estaActivo()) {
            abort(403, 'El usuario no se encuentra activo.');
        }

        if (empty($usuario->entidad_id)) {
            abort(403, 'El usuario no tiene una entidad asignada.');
        }
    }
}
