
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlantillaDocumento extends Model
{
    protected $table = 'plantillas_documento';

    /**
     * La tabla solamente tiene created_at.
     * No existe la columna updated_at en el SQL.
     */
    public const UPDATED_AT = null;

    protected $fillable = [
        'tipo_tramite_id',
        'version',
        'contenido_html',
        'activa',
        'creado_por',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'activa' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Tipo de trámite al que pertenece la plantilla.
     */
    public function tipoTramite(): BelongsTo
    {
        return $this->belongsTo(
            TipoTramite::class,
            'tipo_tramite_id'
        );
    }

    /**
     * Usuario que creó la plantilla.
     */
    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'creado_por'
        );
    }

    /**
     * Trámites que utilizan esta plantilla.
     */
    public function tramites(): HasMany
    {
        return $this->hasMany(
            Tramite::class,
            'plantilla_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Indica si la plantilla está activa.
     */
    public function estaActiva(): bool
    {
        return $this->activa;
    }

    /**
     * Obtiene el número de versión.
     */
    public function obtenerVersion(): int
    {
        return $this->version;
    }

    /*
    |--------------------------------------------------------------------------
    | Consultas
    |--------------------------------------------------------------------------
    */

    /**
     * Filtra únicamente las plantillas activas.
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }

    /**
     * Filtra las plantillas de un tipo de trámite.
     */
    public function scopeDeTipo(
        Builder $query,
        int $tipoTramiteId
    ): Builder {
        return $query->where(
            'tipo_tramite_id',
            $tipoTramiteId
        );
    }
}
