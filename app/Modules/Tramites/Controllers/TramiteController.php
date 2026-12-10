<?php

namespace App\Modules\Tramites\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TipoTramite;
use App\Models\User;
use App\Modules\Tramites\Requests\StoreTramiteRequest;
use App\Modules\Tramites\Requests\UpdateTramiteEstatusRequest;
use App\Modules\Tramites\Requests\UpdateTramitePagoRequest;
use App\Modules\Tramites\Services\ConstanciaService;
use App\Modules\Tramites\Services\FolioTramiteService;
use App\Modules\Tramites\Services\TramiteEvidenciaService;
use App\Modules\Tramites\Services\TramiteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TramiteController extends Controller
{
    public function __construct(
        private TramiteService $tramiteService,
        private FolioTramiteService $folioService,
        private TramiteEvidenciaService $evidenciaService,
        private ConstanciaService $constanciaService
    ) {}

    /**
     * GET /api/v1/tramites
     *
     * Lista los trámites de la entidad del usuario.
     */
    public function index(Request $request): JsonResponse
    {
        $usuario = $this->usuarioAutenticado($request);

        $porPagina = (int) $request->query('per_page', 15);

        $filtros = $request->query();

        unset($filtros['per_page'], $filtros['page']);

        $tramites = $this->tramiteService->listar(
            $usuario,
            $filtros,
            $porPagina
        );

        return response()->json([
            'success' => true,
            'message' => 'Trámites consultados correctamente.',
            'data' => $tramites,
        ]);
    }

    /**
     * GET /api/v1/tramites/siguiente-folio
     *
     * Previsualiza el siguiente folio disponible.
     */
    public function siguienteFolio(Request $request): JsonResponse
    {
        $usuario = $this->usuarioAutenticado($request);

        $datos = $request->validate([
            'tipo_tramite_id' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        $tipoTramite = TipoTramite::query()
            ->where('entidad_id', $usuario->entidad_id)
            ->whereKey($datos['tipo_tramite_id'])
            ->firstOrFail();

        $folio = $this->folioService->previsualizar(
            $usuario->entidad_id,
            $tipoTramite
        );

        return response()->json([
            'success' => true,
            'message' => 'Folio previsualizado correctamente.',
            'data' => [
                'folio' => $folio,
            ],
        ]);
    }

    /**
     * GET /api/v1/tramites/{id}
     *
     * Consulta el detalle de un trámite.
     */
    public function show(
        Request $request,
        int $id
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $tramite = $this->tramiteService->obtener(
            $id,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Trámite consultado correctamente.',
            'data' => $tramite,
        ]);
    }

    /**
     * POST /api/v1/tramites
     *
     * Registra un trámite y sus evidencias iniciales.
     */
    public function store(
        StoreTramiteRequest $request
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $datos = $request->validated();

        $archivos = $datos['evidencias'] ?? [];

        unset($datos['evidencias']);

        $tramite = $this->tramiteService->crear(
            $datos,
            $usuario
        );

        $evidencias = [];

        if (count($archivos) > 0) {
            $evidencias = $this->evidenciaService->subirVarias(
                $tramite->id,
                $archivos,
                $usuario
            );
        }

        $tramite->load([
            'tipoTramite',
            'habitante.persona',
            'plantillaDocumento',
            'evidencias',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Trámite registrado correctamente.',
            'data' => [
                'tramite' => $tramite,
                'evidencias' => $evidencias,
            ],
        ], 201);
    }

    /**
     * PATCH /api/v1/tramites/{id}/estatus
     *
     * Actualiza el estado del trámite.
     */
    public function actualizarEstatus(
        UpdateTramiteEstatusRequest $request,
        int $id
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $tramite = $this->tramiteService->cambiarEstatus(
            $id,
            $request->validated(),
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Estatus del trámite actualizado correctamente.',
            'data' => $tramite,
        ]);
    }

    /**
     * PATCH /api/v1/tramites/{id}/pago
     *
     * Registra el pago o la exención del trámite.
     */
    public function actualizarPago(
        UpdateTramitePagoRequest $request,
        int $id
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $tramite = $this->tramiteService->actualizarPago(
            $id,
            $request->validated(),
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Información de pago actualizada correctamente.',
            'data' => $tramite,
        ]);
    }

    /**
     * POST /api/v1/tramites/{id}/evidencias
     *
     * Adjunta nuevas evidencias a un trámite.
     */
    public function subirEvidencias(
        Request $request,
        int $id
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

        $evidencias = $this->evidenciaService->subirVarias(
            $id,
            $datos['evidencias'],
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Evidencias adjuntadas correctamente.',
            'data' => $evidencias,
        ], 201);
    }

    /**
     * GET /api/v1/tramites/{id}/constancia-preview
     *
     * Genera la vista previa HTML de la constancia.
     */
    public function constanciaPreview(
        Request $request,
        int $id
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $html = $this->constanciaService->previsualizar(
            $id,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Vista previa generada correctamente.',
            'data' => [
                'html' => $html,
            ],
        ]);
    }

    /**
     * GET /api/v1/tramites/{id}/pdf
     *
     * Descarga el PDF de la constancia.
     */
    public function descargarPdf(
        Request $request,
        int $id
    ) {
        $usuario = $this->usuarioAutenticado($request);

        $ruta = $this->constanciaService->obtenerPdf(
            $id,
            $usuario
        );

        return response()->download(
            $ruta,
            basename($ruta),
            [
                'Content-Type' => 'application/pdf',
            ]
        );
    }

    /**
     * POST /api/v1/tramites/{id}/generar-pdf
     *
     * Genera y almacena el PDF de la constancia.
     *
     * Este método puede utilizarse desde una ruta adicional.
     */
    public function generarPdf(
        Request $request,
        int $id
    ): JsonResponse {
        $usuario = $this->usuarioAutenticado($request);

        $ruta = $this->constanciaService->generarPdf(
            $id,
            $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Constancia PDF generada correctamente.',
            'data' => [
                'ruta' => $ruta,
                'archivo' => basename($ruta),
            ],
        ], 201);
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
