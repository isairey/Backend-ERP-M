<?php

namespace App\Modules\Padron\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Habitante;
use App\Models\User;
use App\Modules\Padron\Services\HabitanteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HabitanteController extends Controller
{
    public function __construct(
        private readonly HabitanteService $habitanteService
    ) {
    }

    /**
     * Listar habitantes de la entidad del usuario autenticado.
     */
    public function index(Request $request): JsonResponse
    {
        $usuario = $request->user();

        if (!$usuario instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'No hay un usuario autenticado.',
            ], 401);
        }

        $filtrosValidados = $request->validate([
            'buscar' => [
                'nullable',
                'string',
                'max:255',
            ],
            'estatus' => [
                'nullable',
                'string',
                Rule::in(Habitante::ESTADOS_VALIDOS),
            ],
            'unidad_territorial_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'sujeto_obligaciones' => [
                'nullable',
                'boolean',
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $filtros = [
            'buscar' => $filtrosValidados['buscar'] ?? null,
            'estatus' => $filtrosValidados['estatus'] ?? null,
            'unidad_territorial_id' => $filtrosValidados['unidad_territorial_id'] ?? null,
            'sujeto_obligaciones' => $filtrosValidados['sujeto_obligaciones'] ?? null,
        ];

        $porPagina = (int) ($filtrosValidados['per_page'] ?? 15);

        $habitantes = $this->habitanteService->listar(
            $usuario,
            $filtros,
            $porPagina
        );

        return response()->json([
            'success' => true,
            'message' => 'Habitantes consultados correctamente.',
            'data' => $habitantes,
        ]);
    }
}
