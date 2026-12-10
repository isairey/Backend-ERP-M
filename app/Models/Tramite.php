
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tramite extends Model
{
    protected $table = 'tramites';

    protected $fillable = [
        'entidad_id',
        'periodo_id',
        'tipo_tramite_id',
        'plantilla_id',
        'habitante_id',
        'autoridad_firmante_id',
        'folio',
        'estatus',
        'datos_capturados',
        'monto_aplicado',
        'exento_pago',
        'motivo_exencion',
        'movimiento_caja_id',
        'pdf_ruta',
        'usuario_registro_id',
        'usuario_resolucion_id',
        'motivo_resolucion',
        'fecha_solicitud',
        'fecha_resolucion',
    ];

    protected function casts(): array
    {
        return [
            'datos_capturados' => 'array',
            'monto_aplicado' => 'decimal:2',
            'exento_pago' => 'boolean',
            'fecha_solicitud' => 'datetime',
            'fecha_resolucion' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Estados del trámite
    |--------------------------------------------------------------------------
    */

    public const ESTATUS_PENDIENTE = 'PENDIENTE';
    public const ESTATUS_EN_REVISION = 'EN_REVISION';
    public const ESTATUS_AUTORIZADO = 'AUTORIZADO';
    public const ESTATUS_COMPLETADO = 'COMPLETADO';
    public const ESTATUS_RECHAZADO = 'RECHAZADO';
    public const ESTATUS_CANCELADO = 'CANCELADO';

    public const ESTATUS_DISPONIBLES = [
        self::ESTATUS_PENDIENTE,
        self::ESTATUS_EN_REVISION,
        self::ESTATUS_AUTORIZADO,
        self::ESTATUS_COMPLETADO,
        self::ESTATUS_RECHAZADO,
        self::ESTATUS_CANCELADO,
    ];

    /*
    |--------------------------------------------------------------------------
    | Relaciones principales
    |--------------------------------------------------------------------------
    */

    public function entidad(): BelongsTo
    {
        return $this->belongsTo(Entidad::class, 'entidad_id');
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(
            PeriodoAdministracion::class,
            'periodo_id'
        );
    }

    public function tipoTramite(): BelongsTo
    {
        return $this->belongsTo(
            TipoTramite::class,
            'tipo_tramite_id'
        );
    }

    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(
            PlantillaDocumento::class,
            'plantilla_id'
        );
    }

    public function habitante(): BelongsTo
    {
        return $this->belongsTo(
            Habitante::class,
            'habitante_id'
        );
    }

    public function autoridadFirmante(): BelongsTo
    {
        return $this->belongsTo(
            AutoridadPeriodo::class,
            'autoridad_firmante_id'
        );
    }

    public function movimientoCaja(): BelongsTo
    {
        return $this->belongsTo(
            MovimientoFinanciero::class,
            'movimiento_caja_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Usuarios responsables
    |--------------------------------------------------------------------------
    */

    public function usuarioRegistro(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'usuario_registro_id'
        );
    }

    public function usuarioResolucion(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'usuario_resolucion_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Evidencias e historial
    |--------------------------------------------------------------------------
    */

    public function evidencias(): HasMany
    {
        return $this->hasMany(
            TramiteEvidencia::class,
            'tramite_id'
        );
    }

    public function historialEstados(): HasMany
    {
        return $this->hasMany(
            TramiteHistorialEstado::class,
            'tramite_id'
        )->orderBy('created_at', 'asc');
    }

    /*
    |--------------------------------------------------------------------------
    | Consultas auxiliares
    |--------------------------------------------------------------------------
    */

    public function estaPendiente(): bool
    {
        return $this->estatus === self::ESTATUS_PENDIENTE;
    }

    public function estaPagado(): bool
    {
        return $this->exento_pago || $this->movimiento_caja_id !== null;
    }

    public function puedeExpedirse(): bool
    {
        return in_array(
            $this->estatus,
            [
                self::ESTATUS_AUTORIZADO,
                self::ESTATUS_COMPLETADO,
            ],
            true
        ) && $this->estaPagado();
    }
}
