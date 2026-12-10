
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutoridadPeriodo extends Model
{
    protected $table = 'autoridades_periodo';

    protected $fillable = [
        'periodo_id',
        'persona_id',
        'usuario_id',
        'cargo',
        'firma_url',
        'fecha_inicio',
        'fecha_fin',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'activo' => 'boolean',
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
     * Periodo administrativo al que pertenece la autoridad.
     */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(
            PeriodoAdministracion::class,
            'periodo_id'
        );
    }

    /**
     * Datos personales de la autoridad.
     */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(
            Persona::class,
            'persona_id'
        );
    }

    /**
     * Usuario del sistema asociado a la autoridad.
     * Puede ser NULL.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'usuario_id'
        );
    }

    /**
     * Trámites en los que esta autoridad aparece como firmante.
     */
    public function tramitesFirmados(): HasMany
    {
        return $this->hasMany(
            Tramite::class,
            'autoridad_firmante_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    public function estaActiva(): bool
    {
        return $this->activo;
    }

    public function tieneUsuarioAsignado(): bool
    {
        return $this->usuario_id !== null;
    }

    public function tieneFirma(): bool
    {
        return !empty($this->firma_url);
    }

    public function estaVigente(): bool
    {
        $hoy = now()->toDateString();

        return $this->activo
            && $this->fecha_inicio->toDateString() <= $hoy
            && (
                $this->fecha_fin === null
                || $this->fecha_fin->toDateString() >= $hoy
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Consultas
    |--------------------------------------------------------------------------
    */

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeDePeriodo(
        Builder $query,
        int $periodoId
    ): Builder {
        return $query->where('periodo_id', $periodoId);
    }

    public function scopeVigentes(Builder $query): Builder
    {
        $hoy = now()->toDateString();

        return $query
            ->where('activo', true)
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->where(function (Builder $consulta) use ($hoy) {
                $consulta
                    ->whereNull('fecha_fin')
                    ->orWhereDate('fecha_fin', '>=', $hoy);
            });
    }

    public function scopeConCargo(
        Builder $query,
        string $cargo
    ): Builder {
        return $query->where('cargo', $cargo);
    }
}
