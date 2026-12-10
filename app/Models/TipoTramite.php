
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoTramite extends Model
{
    protected $table = 'tipos_tramite';

    protected $fillable = [
        'entidad_id',
        'nombre',
        'descripcion',
        'prefijo_folio',
        'costo_base',
        'requiere_pago',
        'requiere_autorizacion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'costo_base' => 'decimal:2',
            'requiere_pago' => 'boolean',
            'requiere_autorizacion' => 'boolean',
            'activo' => 'boolean',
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

    public function plantillas(): HasMany
    {
        return $this->hasMany(
            PlantillaDocumento::class,
            'tipo_tramite_id'
        )->orderByDesc('version');
    }

    public function plantillaActiva(): HasMany
    {
        return $this->hasMany(
            PlantillaDocumento::class,
            'tipo_tramite_id'
        )->where('activa', true);
    }

    public function tramites(): HasMany
    {
        return $this->hasMany(
            Tramite::class,
            'tipo_tramite_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Consultas auxiliares
    |--------------------------------------------------------------------------
    */

    public function estaActivo(): bool
    {
        return $this->activo;
    }

    public function requierePago(): bool
    {
        return $this->requiere_pago;
    }

    public function requiereAutorizacion(): bool
    {
        return $this->requiere_autorizacion;
    }

    public function obtenerCosto(): string
    {
        return $this->costo_base;
    }

    public function tienePlantillaActiva(): bool
    {
        return $this->plantillas()
            ->where('activa', true)
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeDeEntidad($query, int $entidadId)
    {
        return $query->where('entidad_id', $entidadId);
    }

    public function scopeConPlantillaActiva($query)
    {
        return $query->whereHas('plantillaActiva');
    }
}
