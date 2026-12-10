
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetodoPago extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Configuración de tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'metodos_pago';

    /**
     * Esta tabla no tiene created_at ni updated_at.
     */
    public $timestamps = false;

    /*
    |--------------------------------------------------------------------------
    | Asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'entidad_id',
        'nombre',
        'requiere_referencia',
        'activo',
    ];

    /*
    |--------------------------------------------------------------------------
    | Conversiones
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'entidad_id' => 'integer',
            'requiere_referencia' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Entidad propietaria del método de pago.
     *
     * Si entidad_id es NULL, el método es global.
     */
    public function entidad(): BelongsTo
    {
        return $this->belongsTo(
            Entidad::class,
            'entidad_id'
        );
    }

    /**
     * Movimientos financieros que utilizan este método.
     */
    public function movimientosFinancieros(): HasMany
    {
        return $this->hasMany(
            MovimientoFinanciero::class,
            'metodo_pago_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Comprueba si el método está activo.
     */
    public function estaActivo(): bool
    {
        return $this->activo === true;
    }

    /**
     * Comprueba si requiere una referencia de pago.
     */
    public function requiereReferencia(): bool
    {
        return $this->requiere_referencia === true;
    }

    /**
     * Comprueba si es un método global.
     */
    public function esGlobal(): bool
    {
        return $this->entidad_id === null;
    }

    /**
     * Comprueba si pertenece a una entidad.
     */
    public function perteneceAEntidad(int $entidadId): bool
    {
        return $this->entidad_id === $entidadId;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Métodos de pago activos.
     */
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Métodos globales.
     */
    public function scopeGlobales($query)
    {
        return $query->whereNull('entidad_id');
    }

    /**
     * Métodos personalizados de una entidad.
     */
    public function scopeDeEntidad($query, int $entidadId)
    {
        return $query->where('entidad_id', $entidadId);
    }

    /**
     * Métodos disponibles para una entidad:
     * globales y personalizados.
     */
    public function scopeDisponiblesParaEntidad($query, int $entidadId)
    {
        return $query->where(function ($subquery) use ($entidadId) {
            $subquery
                ->whereNull('entidad_id')
                ->orWhere('entidad_id', $entidadId);
        });
    }

    /**
     * Métodos que requieren referencia.
     */
    public function scopeConReferencia($query)
    {
        return $query->where('requiere_referencia', true);
    }
}
