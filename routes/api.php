
<?php

use Illuminate\Support\Facades\Route;

use App\Modules\Tramites\Controllers\TramiteController;
use App\Modules\Tramites\Controllers\TipoTramiteController;
use App\Modules\Tramites\Controllers\PlantillaDocumentoController;
use App\Modules\Tramites\Controllers\TramiteEvidenciaController;

use App\Modules\Padron\Controllers\HabitanteController;
use App\Modules\Administracion\Controllers\AutoridadPeriodoController;
use App\Modules\Caja\Controllers\MovimientoFinancieroController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | TRÁMITES
    |--------------------------------------------------------------------------
    */

    Route::get('/tramites', [TramiteController::class, 'index']);

    // Importante: esta ruta va antes de /tramites/{id}
    Route::get('/tramites/siguiente-folio', [
        TramiteController::class,
        'siguienteFolio'
    ]);

    Route::post('/tramites', [
        TramiteController::class,
        'store'
    ]);

    Route::get('/tramites/{id}', [
        TramiteController::class,
        'show'
    ]);

    Route::patch('/tramites/{id}/estatus', [
        TramiteController::class,
        'actualizarEstatus'
    ]);

    Route::patch('/tramites/{id}/pago', [
        TramiteController::class,
        'actualizarPago'
    ]);

    Route::post('/tramites/{id}/evidencias', [
        TramiteEvidenciaController::class,
        'store'
    ]);

    Route::get('/tramites/{id}/constancia-preview', [
        TramiteController::class,
        'constanciaPreview'
    ]);

    Route::get('/tramites/{id}/pdf', [
        TramiteController::class,
        'descargarPdf'
    ]);

    /*
    |--------------------------------------------------------------------------
    | TIPOS DE TRÁMITE
    |--------------------------------------------------------------------------
    */

    Route::get('/tipos-tramite', [
        TipoTramiteController::class,
        'index'
    ]);

    Route::post('/tipos-tramite', [
        TipoTramiteController::class,
        'store'
    ]);

    Route::put('/tipos-tramite/{id}', [
        TipoTramiteController::class,
        'update'
    ]);

    /*
    |--------------------------------------------------------------------------
    | PLANTILLAS DE DOCUMENTOS
    |--------------------------------------------------------------------------
    */

    Route::get('/tipos-tramite/{tipoId}/plantillas', [
        PlantillaDocumentoController::class,
        'index'
    ]);

    Route::post('/tipos-tramite/{tipoId}/plantillas', [
        PlantillaDocumentoController::class,
        'store'
    ]);

    Route::patch(
        '/tipos-tramite/{tipoId}/plantillas/{plantillaId}/activar',
        [PlantillaDocumentoController::class, 'activar']
    );

    /*
    |--------------------------------------------------------------------------
    | PADRÓN DE HABITANTES
    |--------------------------------------------------------------------------
    */

    Route::get('/habitantes', [
        HabitanteController::class,
        'index'
    ]);

    /*
    |--------------------------------------------------------------------------
    | AUTORIDADES DEL PERIODO
    |--------------------------------------------------------------------------
    */

    Route::get('/autoridades-periodo', [
        AutoridadPeriodoController::class,
        'index'
    ]);

    /*
    |--------------------------------------------------------------------------
    | MOVIMIENTOS FINANCIEROS
    |--------------------------------------------------------------------------
    */

    Route::get('/movimientos-financieros', [
        MovimientoFinancieroController::class,
        'index'
    ]);

});
