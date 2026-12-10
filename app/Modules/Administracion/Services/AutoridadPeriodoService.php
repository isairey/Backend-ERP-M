<?php

namespace App\Modules\Administracion\Services;

use App\Models\AutoridadPeriodo;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AutoridadPeriodoService
{
    /**
     * Listar autoridades de los periodos de la entidad del usuario.
     */
    public function listar(
        User $usuario,
        array $filtros = [],
        int $porPagina = 15
    ): LengthAwarePaginator {
        $this->validarUsuario($usuario);

        $query = AutoridadPeriodo::query()
            ->whereHas('periodo', function ($consulta) use ($usuario) {
                $consulta->where('entidad_id', $usuario->entidad_id);
            })
            ->with([
                'periodo',
                'persona',
                'usuario',
            ]);

        if (!empty($filtros['periodo_id'])) {
            $query->where('periodo_id', $filtros['periodo_id']);
        }

        if (!empty($filtros['cargo'])) {
            $query->where(
                'cargo',
                'LIKE',
                '%' . trim($filtros['cargo']) . '%'
            );
        }

        if (isset($filtros['activo'])) {
            $query->where(
                'activo',
                filter_var(
                    $filtros['activo'],
                    FILTER_VALIDATE_BOOLEAN
                )
            );
        }

        if (!empty($filtros['buscar'])) {
            $termino = trim($filtros['buscar']);

            $query->whereHas('persona', function ($consulta) use ($termino) {
                $consulta->where(function ($busqueda) use ($termino) {
                    $busqueda
                        ->where('nombres', 'LIKE', "%{$termino}%")
                        ->orWhere('apellido_paterno', 'LIKE', "%{$termino}%")
                        ->orWhere('apellido_materno', 'LIKE', "%{$termino}%")
                        ->orWhere('curp', 'LIKE', "%{$termino}%");
                });
            });
        }

        return $query
            ->orderByDesc('id')
            ->paginate(max(1, min($porPagina, 100)));
    }

    /**
     * Obtener una autoridad por ID.
     */
    public function obtener(
        int $autoridadId,
        User $usuario
    ): AutoridadPeriodo {
        $this->validarUsuario($usuario);

        return AutoridadPeriodo::query()
            ->whereHas('periodo', function ($consulta) use ($usuario) {
                $consulta->where('entidad_id', $usuario->entidad_id);
            })
            ->with([
                'periodo',
                'persona',
                'usuario',
                'tramitesFirmados',
            ])
            ->findOrFail($autoridadId);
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
