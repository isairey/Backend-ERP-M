<?php

namespace App\Modules\Caja\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MovimientoFinanciero;
use App\Models\User;
use App\Modules\Caja\Services\MovimientoFinancieroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MovimientoFinancieroController extends Controller
{
    public function __construct(
        private readonly MovimientoFinancieroService $movimientoFinancieroService
    ) {
    }

    /**
     * Listar movimientos financieros.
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
            'tipo' => [
                'nullable',
                'string',
                Rule::in(MovimientoFinanciero::TIPOS_VALIDOS),
            ],
            'estatus' => [
                'nullable',
                'string',
                Rule::in(MovimientoFinanciero::ESTADOS_VALIDOS),
            ],
            'periodo_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'habitante_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'concepto_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'fecha_desde' => [
                'nullable',
                'date',
            ],
            'fecha_hasta' => [
                'nullable',
                'date',
                'after_or_equal:fecha_desde',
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
            'tipo' => $filtrosValidados['tipo'] ?? null,
            'estatus' => $filtrosValidados['estatus'] ?? null,
            'periodo_id' => $filtrosValidados['periodo_id'] ?? null,
            'habitante_id' => $filtrosValidados['habitante_id'] ?? null,
            'concepto_id' => $filtrosValidados['concepto_id'] ?? null,
            'fecha_desde' => $filtrosValidados['fecha_desde'] ?? null,
            'fecha_hasta' => $filtrosValidados['fecha_hasta'] ?? null,
            'buscar' => $filtrosValidados['buscar'] ?? null,
        ];

        $porPagina = (int) ($filtrosValidados['per_page'] ?? 15);

        $movimientos = $this->movimientoFinancieroService->listar(
            $usuario,
            $filtros,
            $porPagina
        );

        return response()->json([
            'success' => true,
            'message' => 'Movimientos financieros consultados correctamente.',
            'data' => $movimientos,
        ]);
    }

    /**
     * Obtener un movimiento financiero por ID.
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

        $movimiento = $this->movimientoFinancieroService->obtener(
            $id,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Movimiento financiero consultado correctamente.',
            'data' => $movimiento,
        ]);
    }

    /**
     * Listar ingresos vigentes para asociarlos a trámites.
     */
    public function ingresosVigentes(Request $request): JsonResponse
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
            'habitante_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'concepto_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'fecha_desde' => [
                'nullable',
                'date',
            ],
            'fecha_hasta' => [
                'nullable',
                'date',
                'after_or_equal:fecha_desde',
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
            'habitante_id' => $filtrosValidados['habitante_id'] ?? null,
            'concepto_id' => $filtrosValidados['concepto_id'] ?? null,
            'fecha_desde' => $filtrosValidados['fecha_desde'] ?? null,
            'fecha_hasta' => $filtrosValidados['fecha_hasta'] ?? null,
            'buscar' => $filtrosValidados['buscar'] ?? null,
        ];

        $porPagina = (int) ($filtrosValidados['per_page'] ?? 15);

        $movimientos = $this->movimientoFinancieroService
            ->listarIngresosVigentes(
                $usuario,
                $filtros,
                $porPagina
            );

        return response()->json([
            'success' => true,
            'message' => 'Ingresos vigentes consultados correctamente.',
            'data' => $movimientos,
        ]);
    }
}
