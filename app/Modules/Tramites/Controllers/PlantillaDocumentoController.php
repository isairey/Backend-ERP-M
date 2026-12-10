<?php

namespace App\Modules\Tramites\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Tramites\Requests\StorePlantillaDocumentoRequest;
use App\Modules\Tramites\Services\PlantillaDocumentoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlantillaDocumentoController extends Controller
{
    public function __construct(
        private PlantillaDocumentoService $plantillaDocumentoService
    ) {}

    /**
     * GET /api/v1/tipos-tramite/{tipoTramiteId}/plantillas
     *
     * Lista las plantillas de un tipo de trámite.
     */
    public function index(
        Request $request,
        int $tipoTramiteId
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $plantillas = $this->plantillaDocumentoService->listar(
            $tipoTramiteId,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Plantillas consultadas correctamente.',
            'data' => $plantillas,
        ]);
    }

    /**
     * GET /api/v1/tipos-tramite/{tipoTramiteId}/plantillas/{plantillaId}
     *
     * Consulta una plantilla específica.
     */
    public function show(
        Request $request,
        int $tipoTramiteId,
        int $plantillaId
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $plantilla = $this->plantillaDocumentoService->obtener(
            $plantillaId,
            $tipoTramiteId,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Plantilla consultada correctamente.',
            'data' => $plantilla,
        ]);
    }

    /**
     * POST /api/v1/tipos-tramite/{tipoTramiteId}/plantillas
     *
     * Crea una nueva versión de plantilla.
     */
    public function store(
        StorePlantillaDocumentoRequest $request,
        int $tipoTramiteId
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $plantilla = $this->plantillaDocumentoService->crear(
            $tipoTramiteId,
            $request->validated(),
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Nueva versión de plantilla creada correctamente.',
            'data' => $plantilla,
        ], 201);
    }

    /**
     * PATCH /api/v1/tipos-tramite/{tipoTramiteId}/plantillas/{plantillaId}/activar
     *
     * Activa una versión y desactiva las demás.
     */
    public function activar(
        Request $request,
        int $tipoTramiteId,
        int $plantillaId
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $plantilla = $this->plantillaDocumentoService->activar(
            $tipoTramiteId,
            $plantillaId,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Plantilla activada correctamente.',
            'data' => $plantilla,
        ]);
    }

    /**
     * PATCH /api/v1/tipos-tramite/{tipoTramiteId}/plantillas/{plantillaId}/desactivar
     *
     * Desactiva una plantilla.
     */
    public function desactivar(
        Request $request,
        int $tipoTramiteId,
        int $plantillaId
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $plantilla = $this->plantillaDocumentoService->desactivar(
            $tipoTramiteId,
            $plantillaId,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Plantilla desactivada correctamente.',
            'data' => $plantilla,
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
