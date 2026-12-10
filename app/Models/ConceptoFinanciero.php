
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConceptoFinanciero extends Model
{
    use HasFactory;

    /**
     * Tabla asociada.
     */
    protected $table = 'conceptos_financieros';

    /**
     * Atributos asignables masivamente.
     */
    protected $fillable = [
        'entidad_id',
        'categoria_id',
        'nombre',
        'monto_sugerido',
        'activo',
    ];

    /**
     * Conversión de atributos.
     */
    protected function casts(): array
    {
        return [
            'monto_sugerido' => 'decimal:2',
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
     * Entidad propietaria del concepto.
     */
    public function entidad(): BelongsTo
    {
        return $this->belongsTo(
            Entidad::class,
            'entidad_id'
        );
    }

    /**
     * Categoría financiera a la que pertenece.
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(
            CategoriaFinanciera::class,
            'categoria_id'
        );
    }

    /**
     * Movimientos financieros que utilizan este concepto.
     */
    public function movimientosFinancieros(): HasMany
    {
        return $this->hasMany(
            MovimientoFinanciero::class,
            'concepto_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Verifica si el concepto está activo.
     */
    public function estaActivo(): bool
    {
        return $this->activo === true;
    }

    /**
     * Verifica si tiene un monto sugerido.
     */
    public function tieneMontoSugerido(): bool
    {
        return $this->monto_sugerido !== null;
    }

    /**
     * Obtiene el monto sugerido.
     */
    public function obtenerMontoSugerido(): ?float
    {
        return $this->monto_sugerido !== null
            ? (float) $this->monto_sugerido
            : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Conceptos activos.
     */
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Conceptos de una entidad.
     */
    public function scopeDeEntidad($query, int $entidadId)
    {
        return $query->where('entidad_id', $entidadId);
    }

    /**
     * Conceptos de una categoría.
     */
    public function scopeDeCategoria($query, int $categoriaId)
    {
        return $query->where('categoria_id', $categoriaId);
    }

    /**
     * Buscar conceptos por nombre.
     */
    public function scopeBuscar($query, string $termino)
    {
        return $query->where(
            'nombre',
            'LIKE',
            "%{$termino}%"
        );
    }

    /**
     * Conceptos que tienen monto sugerido.
     */
    public function scopeConMontoSugerido($query)
    {
        return $query->whereNotNull('monto_sugerido');
    }
}
