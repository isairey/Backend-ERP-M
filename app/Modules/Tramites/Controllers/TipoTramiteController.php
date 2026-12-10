<?php

namespace App\Modules\Tramites\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Tramites\Requests\StoreTipoTramiteRequest;
use App\Modules\Tramites\Requests\UpdateTipoTramiteRequest;
use App\Modules\Tramites\Services\TipoTramiteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TipoTramiteController extends Controller
{
    public function __construct(
        private TipoTramiteService $tipoTramiteService
    ) {}

    /**
     * GET /api/v1/tipos-tramite
     *
     * Lista los tipos de trámite de la entidad.
     */
    public function index(Request $request): JsonResponse
    {
        $usuario = $this->usuarioAutenticado($request);

        $porPagina = (int) $request->query('per_page', 15);

        $filtros = $request->query();

        unset($filtros['per_page'], $filtros['page']);

        $tiposTramite = $this->tipoTramiteService->listar(
            $usuario,
            $filtros,
            $porPagina
        );

        return response()->json([
            'success' => true,
            'message' => 'Tipos de trámite consultados correctamente.',
            'data' => $tiposTramite,
        ]);
    }

    /**
     * GET /api/v1/tipos-tramite/{id}
     *
     * Consulta un tipo de trámite específico.
     */
    public function show(
        Request $request,
        int $id
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $tipoTramite = $this->tipoTramiteService->obtener(
            $id,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Tipo de trámite consultado correctamente.',
            'data' => $tipoTramite,
        ]);
    }

    /**
     * POST /api/v1/tipos-tramite
     *
     * Registra un nuevo tipo de trámite.
     */
    public function store(
        StoreTipoTramiteRequest $request
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $tipoTramite = $this->tipoTramiteService->crear(
            $request->validated(),
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Tipo de trámite creado correctamente.',
            'data' => $tipoTramite,
        ], 201);
    }

    /**
     * PUT /api/v1/tipos-tramite/{id}
     *
     * Actualiza un tipo de trámite.
     */
    public function update(
        UpdateTipoTramiteRequest $request,
        int $id
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $tipoTramite = $this->tipoTramiteService->actualizar(
            $id,
            $request->validated(),
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Tipo de trámite actualizado correctamente.',
            'data' => $tipoTramite,
        ]);
    }

    /**
     * PATCH /api/v1/tipos-tramite/{id}/estado
     *
     * Activa o desactiva un tipo de trámite.
     */
    public function cambiarEstado(
        Request $request,
        int $id
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $datos = $request->validate([
            'activo' => [
                'required',
                'boolean',
            ],
        ]);

        $tipoTramite = $this->tipoTramiteService->cambiarEstado(
            $id,
            (bool) $datos['activo'],
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => $datos['activo']
                ? 'Tipo de trámite activado correctamente.'
                : 'Tipo de trámite desactivado correctamente.',
            'data' => $tipoTramite,
        ]);
    }

    /**
     * Obtiene el usuario autenticado.
     */
    private function usuarioAutenticado(Request $request): User
    {
        $usuario = $request->user();

        if (!$usuario instanceof User) {
            abort(401, 'No hay un usuario autenticado.');
        }

        return $usuario;
    }
}
