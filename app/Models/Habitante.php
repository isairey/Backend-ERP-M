
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Habitante extends Model
{
    use SoftDeletes;

    protected $table = 'habitantes';

    protected $fillable = [
        'entidad_id',
        'persona_id',
        'unidad_territorial_id',
        'numero_padron',
        'estado_civil',
        'ocupacion',
        'direccion',
        'fecha_ingreso',
        'estatus',
        'sujeto_obligaciones',
        'fotografia_url',
        'observaciones',
        'registrado_por',
    ];

    /**
     * Estados permitidos por la columna ENUM.
     */
    public const ESTATUS_ACTIVO = 'ACTIVO';

    public const ESTATUS_INACTIVO = 'INACTIVO';

    public const ESTATUS_BAJA = 'BAJA';

    public const ESTATUS_MIGRANTE = 'MIGRANTE';

    public const ESTATUS_FINADO = 'FINADO';

    public const ESTADOS_VALIDOS = [
        self::ESTATUS_ACTIVO,
        self::ESTATUS_INACTIVO,
        self::ESTATUS_BAJA,
        self::ESTATUS_MIGRANTE,
        self::ESTATUS_FINADO,
    ];

    protected function casts(): array
    {
        return [
            'fecha_ingreso' => 'date',
            'sujeto_obligaciones' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Persona a la que pertenece el registro del padrón.
     */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(
            Persona::class,
            'persona_id'
        );
    }

    /**
     * Entidad municipal del habitante.
     */
    public function entidad(): BelongsTo
    {
        return $this->belongsTo(
            Entidad::class,
            'entidad_id'
        );
    }

    /**
     * Unidad territorial a la que pertenece.
     */
    public function unidadTerritorial(): BelongsTo
    {
        return $this->belongsTo(
            UnidadTerritorial::class,
            'unidad_territorial_id'
        );
    }

    /**
     * Usuario que registró al habitante.
     */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'registrado_por'
        );
    }

    /**
     * Trámites solicitados por este habitante.
     */
    public function tramites(): HasMany
    {
        return $this->hasMany(
            Tramite::class,
            'habitante_id'
        );
    }

    /**
     * Historial de cambios del habitante.
     */
    public function historial(): HasMany
    {
        return $this->hasMany(
            HabitanteHistorial::class,
            'habitante_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    public function estaActivo(): bool
    {
        return $this->estatus === self::ESTATUS_ACTIVO;
    }

    public function tieneObligaciones(): bool
    {
        return $this->sujeto_obligaciones;
    }

    public function puedeSolicitarTramites(): bool
    {
        return $this->estaActivo();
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

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where(
            'estatus',
            self::ESTATUS_ACTIVO
        );
    }

    public function scopeDeEntidad(
        Builder $query,
        int $entidadId
    ): Builder {
        return $query->where('entidad_id', $entidadId);
    }

    public function scopeConObligaciones(Builder $query): Builder
    {
        return $query->where('sujeto_obligaciones', true);
    }

    public function scopeBuscar(
        Builder $query,
        string $termino
    ): Builder {
        return $query->where(function (Builder $consulta) use ($termino) {
            $consulta
                ->where('numero_padron', 'LIKE', "%{$termino}%")
                ->orWhere('direccion', 'LIKE', "%{$termino}%")
                ->orWhereHas('persona', function (Builder $persona) use ($termino) {
                    $persona->where('nombres', 'LIKE', "%{$termino}%")
                        ->orWhere('apellido_paterno', 'LIKE', "%{$termino}%")
                        ->orWhere('apellido_materno', 'LIKE', "%{$termino}%")
                        ->orWhere('curp', 'LIKE', "%{$termino}%");
                });
        });
    }
}
