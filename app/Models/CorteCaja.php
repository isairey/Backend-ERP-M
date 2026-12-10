
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CorteCaja extends Model
{
    use HasFactory;

    /**
     * Tabla asociada.
     */
    protected $table = 'cortes_caja';

    /*
    |--------------------------------------------------------------------------
    | Estados
    |--------------------------------------------------------------------------
    */

    public const ESTATUS_ABIERTO = 'ABIERTO';
    public const ESTATUS_CERRADO = 'CERRADO';
    public const ESTATUS_AUDITADO = 'AUDITADO';

    public const ESTATUS_VALIDOS = [
        self::ESTATUS_ABIERTO,
        self::ESTATUS_CERRADO,
        self::ESTATUS_AUDITADO,
    ];

    /*
    |--------------------------------------------------------------------------
    | Asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'entidad_id',
        'periodo_id',
        'folio_corte',
        'fecha_inicio',
        'fecha_corte',
        'saldo_inicial',
        'total_ingresos',
        'total_egresos',
        'saldo_final',
        'estatus',
        'observaciones',
        'pdf_ruta',
        'usuario_responsable_id',
        'usuario_autorizo_id',
    ];

    /*
    |--------------------------------------------------------------------------
    | Conversiones
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_corte' => 'datetime',
            'saldo_inicial' => 'decimal:2',
            'total_ingresos' => 'decimal:2',
            'total_egresos' => 'decimal:2',
            'saldo_final' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Entidad propietaria del corte.
     */
    public function entidad(): BelongsTo
    {
        return $this->belongsTo(
            Entidad::class,
            'entidad_id'
        );
    }

    /**
     * Periodo administrativo del corte.
     */
    public function periodoAdministracion(): BelongsTo
    {
        return $this->belongsTo(
            PeriodoAdministracion::class,
            'periodo_id'
        );
    }

    /**
     * Usuario responsable del corte.
     */
    public function usuarioResponsable(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'usuario_responsable_id'
        );
    }

    /**
     * Usuario que autorizó el corte.
     */
    public function usuarioAutorizo(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'usuario_autorizo_id'
        );
    }

    /**
     * Movimientos financieros incluidos en el corte.
     */
    public function movimientosFinancieros(): HasMany
    {
        return $this->hasMany(
            MovimientoFinanciero::class,
            'corte_caja_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Comprueba si el corte está abierto.
     */
    public function estaAbierto(): bool
    {
        return $this->estatus === self::ESTATUS_ABIERTO;
    }

    /**
     * Comprueba si el corte está cerrado.
     */
    public function estaCerrado(): bool
    {
        return $this->estatus === self::ESTATUS_CERRADO;
    }

    /**
     * Comprueba si el corte fue auditado.
     */
    public function estaAuditado(): bool
    {
        return $this->estatus === self::ESTATUS_AUDITADO;
    }

    /**
     * Comprueba si el corte tiene autorización registrada.
     */
    public function tieneAutorizacion(): bool
    {
        return $this->usuario_autorizo_id !== null;
    }

    /**
     * Calcula el saldo final esperado.
     */
    public function calcularSaldoFinal(): float
    {
        return (float) $this->saldo_inicial
            + (float) $this->total_ingresos
            - (float) $this->total_egresos;
    }

    /**
     * Comprueba si el saldo final coincide con el cálculo.
     */
    public function saldoFinalEsCorrecto(): bool
    {
        return round($this->calcularSaldoFinal(), 2)
            === round((float) $this->saldo_final, 2);
    }

    /**
     * Comprueba si el estatus es válido.
     */
    public static function esEstatusValido(string $estatus): bool
    {
        return in_array(
            $estatus,
            self::ESTATUS_VALIDOS,
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Filtrar cortes por entidad.
     */
    public function scopeDeEntidad($query, int $entidadId)
    {
        return $query->where('entidad_id', $entidadId);
    }

    /**
     * Filtrar cortes por periodo administrativo.
     */
    public function scopeDePeriodo($query, int $periodoId)
    {
        return $query->where('periodo_id', $periodoId);
    }

    /**
     * Obtener cortes abiertos.
     */
    public function scopeAbiertos($query)
    {
        return $query->where(
            'estatus',
            self::ESTATUS_ABIERTO
        );
    }

    /**
     * Obtener cortes cerrados.
     */
    public function scopeCerrados($query)
    {
        return $query->where(
            'estatus',
            self::ESTATUS_CERRADO
        );
    }

    /**
     * Obtener cortes auditados.
     */
    public function scopeAuditados($query)
    {
        return $query->where(
            'estatus',
            self::ESTATUS_AUDITADO
        );
    }

    /**
     * Buscar por folio de corte.
     */
    public function scopeBuscarPorFolio($query, string $folio)
    {
        return $query->where(
            'folio_corte',
            'LIKE',
            "%{$folio}%"
        );
    }
}
