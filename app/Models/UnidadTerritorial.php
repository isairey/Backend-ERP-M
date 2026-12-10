
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnidadTerritorial extends Model
{
    use HasFactory;

    /**
     * Tabla asociada.
     */
    protected $table = 'unidades_territoriales';

    /**
     * Atributos asignables masivamente.
     */
    protected $fillable = [
        'entidad_id',
        'padre_id',
        'nombre',
        'tipo',
        'activo',
    ];

    /**
     * Conversión de atributos.
     */
    protected function casts(): array
    {
        return [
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
     * Entidad a la que pertenece la unidad territorial.
     */
    public function entidad(): BelongsTo
    {
        return $this->belongsTo(
            Entidad::class,
            'entidad_id'
        );
    }

    /**
     * Unidad territorial padre.
     */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'padre_id'
        );
    }

    /**
     * Unidades territoriales hijas.
     */
    public function hijas(): HasMany
    {
        return $this->hasMany(
            self::class,
            'padre_id'
        );
    }

    /**
     * Habitantes registrados en esta unidad territorial.
     */
    public function habitantes(): HasMany
    {
        return $this->hasMany(
            Habitante::class,
            'unidad_territorial_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Verifica si la unidad territorial está activa.
     */
    public function estaActiva(): bool
    {
        return $this->activo === true;
    }

    /**
     * Verifica si tiene una unidad territorial padre.
     */
    public function tienePadre(): bool
    {
        return $this->padre_id !== null;
    }

    /**
     * Obtiene la ruta jerárquica de la unidad territorial.
     *
     * Ejemplo: Agencia / Barrio / Paraje.
     */
    public function obtenerRutaJerarquica(): string
    {
        $nombres = [$this->nombre];
        $padre = $this->padre;

        while ($padre !== null) {
            array_unshift($nombres, $padre->nombre);
            $padre = $padre->padre;
        }

        return implode(' / ', $nombres);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Unidades territoriales activas.
     */
    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Unidades de una entidad.
     */
    public function scopeDeEntidad($query, int $entidadId)
    {
        return $query->where('entidad_id', $entidadId);
    }

    /**
     * Unidades hijas de otra unidad.
     */
    public function scopeDePadre($query, int $padreId)
    {
        return $query->where('padre_id', $padreId);
    }

    /**
     * Unidades raíz, sin padre.
     */
    public function scopeRaices($query)
    {
        return $query->whereNull('padre_id');
    }

    /**
     * Buscar por nombre o tipo.
     */
    public function scopeBuscar($query, string $termino)
    {
        return $query->where(function ($q) use ($termino) {
            $q->where('nombre', 'LIKE', "%{$termino}%")
                ->orWhere('tipo', 'LIKE', "%{$termino}%");
        });
    }
}
