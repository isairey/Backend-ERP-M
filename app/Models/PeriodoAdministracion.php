
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodoAdministracion extends Model
{
    use HasFactory;

    /**
     * Tabla asociada.
     */
    protected $table = 'periodos_administracion';

    /**
     * Estatus permitidos.
     */
    public const ESTATUS_ACTIVO = 'ACTIVO';
    public const ESTATUS_CERRADO = 'CERRADO';

    public const ESTATUS_VALIDOS = [
        self::ESTATUS_ACTIVO,
        self::ESTATUS_CERRADO,
    ];

    /**
     * Atributos asignables masivamente.
     */
    protected $fillable = [
        'entidad_id',
        'nombre',
        'fecha_inicio',
        'fecha_fin',
        'estatus',
    ];

    /**
     * Conversión de atributos.
     */
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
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
     * Entidad a la que pertenece el periodo.
     */
    public function entidad(): BelongsTo
    {
        return $this->belongsTo(
            Entidad::class,
            'entidad_id'
        );
    }

    /**
     * Autoridades asignadas al periodo.
     */
    public function autoridades(): HasMany
    {
        return $this->hasMany(
            AutoridadPeriodo::class,
            'periodo_id'
        );
    }

    /**
     * Trámites registrados durante el periodo.
     */
    public function tramites(): HasMany
    {
        return $this->hasMany(
            Tramite::class,
            'periodo_id'
        );
    }

    /**
     * Movimientos financieros del periodo.
     */
    public function movimientosFinancieros(): HasMany
    {
        return $this->hasMany(
            MovimientoFinanciero::class,
            'periodo_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Verifica si el periodo está activo.
     */
    public function estaActivo(): bool
    {
        return $this->estatus === self::ESTATUS_ACTIVO;
    }

    /**
     * Verifica si el periodo está cerrado.
     */
    public function estaCerrado(): bool
    {
        return $this->estatus === self::ESTATUS_CERRADO;
    }

    /**
     * Verifica si una fecha pertenece al periodo.
     */
    public function contieneFecha($fecha): bool
    {
        $fecha = \Illuminate\Support\Carbon::parse($fecha);

        return $fecha->between(
            $this->fecha_inicio,
            $this->fecha_fin
        );
    }

    /**
     * Verifica si el periodo está vigente según sus fechas.
     */
    public function estaVigente(): bool
    {
        $hoy = now()->toDateString();

        return $this->estaActivo()
            && $hoy >= $this->fecha_inicio->toDateString()
            && $hoy <= $this->fecha_fin->toDateString();
    }

    /**
     * Verifica si el estatus es válido.
     */
    public static function esEstatusValido(string $estatus): bool
    {
        return in_array($estatus, self::ESTATUS_VALIDOS, true);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Periodos activos.
     */
    public function scopeActivos($query)
    {
        return $query->where(
            'estatus',
            self::ESTATUS_ACTIVO
        );
    }

    /**
     * Periodos cerrados.
     */
    public function scopeCerrados($query)
    {
        return $query->where(
            'estatus',
            self::ESTATUS_CERRADO
        );
    }

    /**
     * Periodos de una entidad.
     */
    public function scopeDeEntidad($query, int $entidadId)
    {
        return $query->where('entidad_id', $entidadId);
    }

    /**
     * Periodos vigentes según sus fechas.
     */
    public function scopeVigentes($query)
    {
        $hoy = now()->toDateString();

        return $query
            ->where('estatus', self::ESTATUS_ACTIVO)
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->whereDate('fecha_fin', '>=', $hoy);
    }
}
