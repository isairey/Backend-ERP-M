<?php

namespace App\Modules\Tramites\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Tramites\Services\TramiteEvidenciaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TramiteEvidenciaController extends Controller
{
    public function __construct(
        private TramiteEvidenciaService $tramiteEvidenciaService
    ) {}

    /**
     * GET /api/v1/tramites/{tramiteId}/evidencias
     *
     * Lista las evidencias de un trámite.
     */
    public function index(
        Request $request,
        int $tramiteId
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $evidencias = $this->tramiteEvidenciaService->listar(
            $tramiteId,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Evidencias consultadas correctamente.',
            'data' => $evidencias,
        ]);
    }

    /**
     * GET /api/v1/tramites/{tramiteId}/evidencias/{evidenciaId}
     *
     * Consulta una evidencia específica.
     */
    public function show(
        Request $request,
        int $tramiteId,
        int $evidenciaId
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $evidencia = $this->tramiteEvidenciaService->obtener(
            $tramiteId,
            $evidenciaId,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Evidencia consultada correctamente.',
            'data' => $evidencia,
        ]);
    }

    /**
     * POST /api/v1/tramites/{tramiteId}/evidencias
     *
     * Sube una o varias evidencias.
     */
    public function store(
        Request $request,
        int $tramiteId
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $datos = $request->validate([
            'evidencias' => [
                'required',
                'array',
                'min:1',
                'max:10',
            ],
            'evidencias.*' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],
        ]);

        $evidencias = $this->tramiteEvidenciaService->subirVarias(
            $tramiteId,
            $datos['evidencias'],
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Evidencias cargadas correctamente.',
            'data' => $evidencias,
        ], 201);
    }

    /**
     * POST /api/v1/tramites/{tramiteId}/evidencias/{evidenciaId}/eliminar
     *
     * Elimina una evidencia.
     */
    public function destroy(
        Request $request,
        int $tramiteId,
        int $evidenciaId
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $this->tramiteEvidenciaService->eliminar(
            $tramiteId,
            $evidenciaId,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Evidencia eliminada correctamente.',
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
