
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TramiteHistorialEstado extends Model
{
    protected $table = 'tramite_historial_estados';

    /**
     * La tabla solamente tiene created_at.
     * No existe updated_at en el SQL.
     */
    public const UPDATED_AT = null;

    protected $fillable = [
        'tramite_id',
        'estatus_anterior',
        'estatus_nuevo',
        'usuario_id',
        'motivo',
    ];

    /**
     * Estados permitidos por la columna ENUM.
     */
    public const ESTATUS_PENDIENTE = 'PENDIENTE';

    public const ESTATUS_EN_REVISION = 'EN_REVISION';

    public const ESTATUS_AUTORIZADO = 'AUTORIZADO';

    public const ESTATUS_COMPLETADO = 'COMPLETADO';

    public const ESTATUS_RECHAZADO = 'RECHAZADO';

    public const ESTATUS_CANCELADO = 'CANCELADO';

    public const ESTADOS_VALIDOS = [
        self::ESTATUS_PENDIENTE,
        self::ESTATUS_EN_REVISION,
        self::ESTATUS_AUTORIZADO,
        self::ESTATUS_COMPLETADO,
        self::ESTATUS_RECHAZADO,
        self::ESTATUS_CANCELADO,
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Trámite al que pertenece el registro histórico.
     */
    public function tramite(): BelongsTo
    {
        return $this->belongsTo(
            Tramite::class,
            'tramite_id'
        );
    }

    /**
     * Usuario que realizó el cambio de estatus.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'usuario_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Comprueba si un estatus es válido.
     */
    public static function esEstatusValido(string $estatus): bool
    {
        return in_array(
            $estatus,
            self::ESTADOS_VALIDOS,
            true
        );
    }

    /**
     * Indica si es el primer registro del historial.
     */
    public function esRegistroInicial(): bool
    {
        return $this->estatus_anterior === null;
    }

    /**
     * Obtiene el estatus anterior.
     */
    public function obtenerEstatusAnterior(): ?string
    {
        return $this->estatus_anterior;
    }

    /**
     * Obtiene el estatus nuevo.
     */
    public function obtenerEstatusNuevo(): string
    {
        return $this->estatus_nuevo;
    }

    /*
    |--------------------------------------------------------------------------
    | Consultas
    |--------------------------------------------------------------------------
    */

    /**
     * Filtra el historial de un trámite.
     */
    public function scopeDeTramite(
        Builder $query,
        int $tramiteId
    ): Builder {
        return $query->where('tramite_id', $tramiteId);
    }

    /**
     * Ordena el historial del más antiguo al más reciente.
     */
    public function scopeCronologico(Builder $query): Builder
    {
        return $query->orderBy('created_at', 'asc');
    }

    /**
     * Filtra por el estatus nuevo.
     */
    public function scopeConEstatus(
        Builder $query,
        string $estatus
    ): Builder {
        return $query->where('estatus_nuevo', $estatus);
    }
}
