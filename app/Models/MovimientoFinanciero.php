
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MovimientoFinanciero extends Model
{
    protected $table = 'movimientos_financieros';

    protected $fillable = [
        'entidad_id',
        'periodo_id',
        'corte_caja_id',
        'tipo',
        'concepto_id',
        'metodo_pago_id',
        'habitante_id',
        'obra_id',
        'folio_recibo',
        'monto',
        'referencia_pago',
        'descripcion',
        'fecha_movimiento',
        'estatus',
        'movimiento_origen_id',
        'usuario_registro_id',
    ];

    /*
    |--------------------------------------------------------------------------
    | Constantes
    |--------------------------------------------------------------------------
    */

    public const TIPO_INGRESO = 'INGRESO';

    public const TIPO_EGRESO = 'EGRESO';

    public const ESTATUS_VIGENTE = 'VIGENTE';

    public const ESTATUS_PENDIENTE_CANCELACION = 'PENDIENTE_CANCELACION';

    public const ESTATUS_CANCELADO = 'CANCELADO';

    public const ESTATUS_CORREGIDO = 'CORREGIDO';

    public const TIPOS_VALIDOS = [
        self::TIPO_INGRESO,
        self::TIPO_EGRESO,
    ];

    public const ESTADOS_VALIDOS = [
        self::ESTATUS_VIGENTE,
        self::ESTATUS_PENDIENTE_CANCELACION,
        self::ESTATUS_CANCELADO,
        self::ESTATUS_CORREGIDO,
    ];

    /*
    |--------------------------------------------------------------------------
    | Conversiones
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'fecha_movimiento' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    public function entidad(): BelongsTo
    {
        return $this->belongsTo(
            Entidad::class,
            'entidad_id'
        );
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(
            PeriodoAdministracion::class,
            'periodo_id'
        );
    }

    public function corteCaja(): BelongsTo
    {
        return $this->belongsTo(
            CorteCaja::class,
            'corte_caja_id'
        );
    }

    public function concepto(): BelongsTo
    {
        return $this->belongsTo(
            ConceptoFinanciero::class,
            'concepto_id'
        );
    }

    public function metodoPago(): BelongsTo
    {
        return $this->belongsTo(
            MetodoPago::class,
            'metodo_pago_id'
        );
    }

    public function habitante(): BelongsTo
    {
        return $this->belongsTo(
            Habitante::class,
            'habitante_id'
        );
    }

    public function obra(): BelongsTo
    {
        return $this->belongsTo(
            Obra::class,
            'obra_id'
        );
    }

    public function movimientoOrigen(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'movimiento_origen_id'
        );
    }

    public function movimientosDerivados(): HasMany
    {
        return $this->hasMany(
            self::class,
            'movimiento_origen_id'
        );
    }

    public function usuarioRegistro(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'usuario_registro_id'
        );
    }

    /**
     * Comprobantes adjuntos al movimiento.
     */
    public function comprobantes(): HasMany
    {
        return $this->hasMany(
            MovimientoComprobante::class,
            'movimiento_id'
        );
    }

    /**
     * Registros de auditoría de ajustes.
     */
    public function ajustesAuditoria(): HasMany
    {
        return $this->hasMany(
            MovimientoAjusteAuditoria::class,
            'movimiento_id'
        );
    }

    /**
     * Trámites relacionados con este movimiento de Caja.
     */
    public function tramites(): HasMany
    {
        return $this->hasMany(
            Tramite::class,
            'movimiento_caja_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    public function esIngreso(): bool
    {
        return $this->tipo === self::TIPO_INGRESO;
    }

    public function esEgreso(): bool
    {
        return $this->tipo === self::TIPO_EGRESO;
    }

    public function estaVigente(): bool
    {
        return $this->estatus === self::ESTATUS_VIGENTE;
    }

    public function estaCancelado(): bool
    {
        return $this->estatus === self::ESTATUS_CANCELADO;
    }

    public function tieneCorteCaja(): bool
    {
        return $this->corte_caja_id !== null;
    }

    public function obtenerMonto(): string
    {
        return $this->monto;
    }

    public static function esTipoValido(string $tipo): bool
    {
        return in_array(
    $tipo,
    self::TIPOS_VALIDOS,
    true
);
    }

    public static function esEstatusValido(string $estatus): bool
    {
        return in_array(
            $estatus,
            self::ESTADOS_VALIDOS,
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Consultas
    |--------------------------------------------------------------------------
    */

    public function scopeIngresos(Builder $query): Builder
    {
        return $query->where('tipo', self::TIPO_INGRESO);
    }

    public function scopeEgresos(Builder $query): Builder
    {
        return $query->where('tipo', self::TIPO_EGRESO);
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where(
            'estatus',
            self::ESTATUS_VIGENTE
        );
    }

    public function scopeDeEntidad(
        Builder $query,
        int $entidadId
    ): Builder {
        return $query->where('entidad_id', $entidadId);
    }

    public function scopeDeHabitante(
        Builder $query,
        int $habitanteId
    ): Builder {
        return $query->where('habitante_id', $habitanteId);
    }

    public function scopeDePeriodo(
        Builder $query,
        int $periodoId
    ): Builder {
        return $query->where('periodo_id', $periodoId);
    }
}
