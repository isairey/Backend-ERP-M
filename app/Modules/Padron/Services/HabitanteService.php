<?php

namespace App\Modules\Padron\Services;

use App\Models\Habitante;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class HabitanteService
{
    /**
     * Lista los habitantes de la entidad del usuario autenticado.
     */
    public function listar(
        User $usuario,
        array $filtros = [],
        int $porPagina = 15
    ): LengthAwarePaginator {
        $this->validarUsuario($usuario);

        $query = Habitante::query()
            ->deEntidad((int) $usuario->entidad_id)
            ->with([
                'persona',
                'unidadTerritorial',
            ]);

        // Búsqueda por nombre, apellidos, CURP,
        // número de padrón o dirección.
        if (!empty($filtros['buscar'])) {
            $termino = trim($filtros['buscar']);

            $query->buscar($termino);
        }

        // Filtrar por estatus.
        if (!empty($filtros['estatus'])) {
            $estatus = strtoupper(trim($filtros['estatus']));

            if (!Habitante::esEstatusValido($estatus)) {
                throw ValidationException::withMessages([
                    'estatus' => [
                        'El estatus seleccionado no es válido.',
                    ],
                ]);
            }

            $query->where('estatus', $estatus);
        }

        // Filtrar por unidad territorial.
        if (!empty($filtros['unidad_territorial_id'])) {
            $query->where(
                'unidad_territorial_id',
                $filtros['unidad_territorial_id']
            );
        }

        // Filtrar habitantes sujetos a obligaciones.
        if (isset($filtros['sujeto_obligaciones'])) {
            $query->where(
                'sujeto_obligaciones',
                filter_var(
                    $filtros['sujeto_obligaciones'],
                    FILTER_VALIDATE_BOOLEAN
                )
            );
        }

        // Ordenar los resultados.
        $query->orderBy('id', 'desc');

        // Limitar el tamaño de página.
        $porPagina = max(1, min($porPagina, 100));

        return $query->paginate($porPagina);
    }

    /**
     * Consulta un habitante por su ID.
     */
    public function obtener(
        int $habitanteId,
        User $usuario
    ): Habitante {
        $this->validarUsuario($usuario);

        return Habitante::query()
            ->deEntidad((int) $usuario->entidad_id)
            ->with([
                'persona',
                'unidadTerritorial',
                'entidad',
                'registradoPor',
            ])
            ->findOrFail($habitanteId);
    }

    /**
     * Valida que el usuario pueda consultar el padrón.
     */
    private function validarUsuario(User $usuario): void
    {
        if (!$usuario->estaActivo()) {
            abort(403, 'El usuario se encuentra inactivo.');
        }

        if (empty($usuario->entidad_id)) {
            abort(
                403,
                'El usuario no tiene una entidad municipal asignada.'
            );
        }
    }
}
