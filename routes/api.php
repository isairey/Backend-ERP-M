
<?php

use Illuminate\Support\Facades\Route;

// Módulo de Trámites
use App\Modules\Tramites\Controllers\TramiteController;
use App\Modules\Tramites\Controllers\TipoTramiteController;
use App\Modules\Tramites\Controllers\PlantillaDocumentoController;
use App\Modules\Tramites\Controllers\TramiteEvidenciaController;

// Módulos externos
use App\Modules\Padron\Controllers\HabitanteController;
use App\Modules\Administracion\Controllers\AutoridadPeriodoController;
use App\Modules\Caja\Controllers\MovimientoFinancieroController;

/*
|--------------------------------------------------------------------------
| API V1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | INFORMACIÓN GENERAL DE LA API
    |--------------------------------------------------------------------------
    */

    Route::get('/', function () {
        return response()->json([
            'success' => true,
            'message' => 'ERP API funcionando correctamente.',
            'data' => [
                'name' => 'ERP API',
                'version' => '1.0.0',
                'status' => 'operational',
            ],
        ]);
    });

    /*
    |--------------------------------------------------------------------------
    | TRÁMITES
    |--------------------------------------------------------------------------
    */

    Route::prefix('tramites')->group(function () {

        Route::get('/', [
            TramiteController::class,
            'index'
        ]);

        Route::get('/siguiente-folio', [
            TramiteController::class,
            'siguienteFolio'
        ]);

        Route::post('/', [
            TramiteController::class,
            'store'
        ]);

        Route::get('/{id}', [
            TramiteController::class,
            'show'
        ])->whereNumber('id');

        Route::patch('/{id}/estatus', [
            TramiteController::class,
            'actualizarEstatus'
        ])->whereNumber('id');

        Route::patch('/{id}/pago', [
            TramiteController::class,
            'actualizarPago'
        ])->whereNumber('id');

        Route::get('/{id}/constancia-preview', [
            TramiteController::class,
            'constanciaPreview'
        ])->whereNumber('id');

        Route::get('/{id}/pdf', [
            TramiteController::class,
            'descargarPdf'
        ])->whereNumber('id');

    });

    /*
    |--------------------------------------------------------------------------
    | EVIDENCIAS DE TRÁMITES
    |--------------------------------------------------------------------------
    */

    Route::prefix('tramites/{tramiteId}/evidencias')
        ->controller(TramiteEvidenciaController::class)
        ->group(function () {

            Route::get('/', 'index');

            Route::get('/{evidenciaId}', 'show');

            Route::post('/', 'store');

            Route::delete('/{evidenciaId}', 'destroy');

        });

    /*
    |--------------------------------------------------------------------------
    | TIPOS DE TRÁMITE
    |--------------------------------------------------------------------------
    */

    Route::prefix('tipos-tramite')->group(function () {

        Route::get('/', [
            TipoTramiteController::class,
            'index'
        ]);

        Route::post('/', [
            TipoTramiteController::class,
            'store'
        ]);

        Route::get('/{id}', [
            TipoTramiteController::class,
            'show'
        ])->whereNumber('id');

        Route::put('/{id}', [
            TipoTramiteController::class,
            'update'
        ])->whereNumber('id');

        Route::patch('/{id}/estado', [
            TipoTramiteController::class,
            'cambiarEstado'
        ])->whereNumber('id');

    });

    /*
    |--------------------------------------------------------------------------
    | PLANTILLAS DE DOCUMENTOS
    |--------------------------------------------------------------------------
    */

    Route::prefix('tipos-tramite/{tipoTramiteId}/plantillas')
        ->controller(PlantillaDocumentoController::class)
        ->group(function () {

            Route::get('/', 'index');

            Route::post('/', 'store');

            Route::get('/{plantillaId}', 'show');

            Route::patch('/{plantillaId}/activar', 'activar');

            Route::patch('/{plantillaId}/desactivar', 'desactivar');

        });

    /*
    |--------------------------------------------------------------------------
    | PADRÓN DE HABITANTES
    |--------------------------------------------------------------------------
    */

    Route::prefix('habitantes')->group(function () {

        Route::get('/', [
            HabitanteController::class,
            'index'
        ]);

        Route::get('/{id}', [
            HabitanteController::class,
            'show'
        ])->whereNumber('id');

    });

    /*
    |--------------------------------------------------------------------------
    | AUTORIDADES DEL PERIODO
    |--------------------------------------------------------------------------
    */

    Route::prefix('autoridades-periodo')->group(function () {

        Route::get('/', [
            AutoridadPeriodoController::class,
            'index'
        ]);

        Route::get('/{id}', [
            AutoridadPeriodoController::class,
            'show'
        ])->whereNumber('id');

    });

    /*
    |--------------------------------------------------------------------------
    | MOVIMIENTOS FINANCIEROS
    |--------------------------------------------------------------------------
    */

    Route::prefix('movimientos-financieros')->group(function () {

        Route::get('/', [
            MovimientoFinancieroController::class,
            'index'
        ]);

        // Rutas específicas antes de las rutas dinámicas.
        Route::get('/ingresos-vigentes', [
            MovimientoFinancieroController::class,
            'ingresosVigentes'
        ]);

        Route::get('/{id}', [
            MovimientoFinancieroController::class,
            'show'
        ])->whereNumber('id');

    });

});
