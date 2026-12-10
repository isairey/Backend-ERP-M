<?php

namespace App\Modules\Administracion\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administracion\Services\AutoridadPeriodoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AutoridadPeriodoController extends Controller
{
    public function __construct(
        private readonly AutoridadPeriodoService $autoridadPeriodoService
    ) {
    }

    /**
     * Listar autoridades de la entidad del usuario autenticado.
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
            'periodo_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'cargo' => [
                'nullable',
                'string',
                'max:100',
            ],
            'activo' => [
                'nullable',
                'boolean',
            ],
            'buscar' => [
                'nullable',
                'string',
                'max:255',
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $filtros = [
            'periodo_id' => $filtrosValidados['periodo_id'] ?? null,
            'cargo' => $filtrosValidados['cargo'] ?? null,
            'activo' => $filtrosValidados['activo'] ?? null,
            'buscar' => $filtrosValidados['buscar'] ?? null,
        ];

        $porPagina = (int) ($filtrosValidados['per_page'] ?? 15);

        $autoridades = $this->autoridadPeriodoService->listar(
            $usuario,
            $filtros,
            $porPagina
        );

        return response()->json([
            'success' => true,
            'message' => 'Autoridades consultadas correctamente.',
            'data' => $autoridades,
        ]);
    }

    /**
     * Obtener una autoridad por su identificador.
     */
    public function show(
        Request $request,
        int $id
    ): JsonResponse {
        $usuario = $request->user();

        if (!$usuario instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'No hay un usuario autenticado.',
            ], 401);
        }

        $autoridad = $this->autoridadPeriodoService->obtener(
            $id,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Autoridad consultada correctamente.',
            'data' => $autoridad,
        ]);
    }
}
