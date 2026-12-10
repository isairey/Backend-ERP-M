
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaFinanciera extends Model
{
    use HasFactory;

    /**
     * Tabla asociada.
     */
    protected $table = 'categorias_financieras';

    /*
    |--------------------------------------------------------------------------
    | Tipos de categoría
    |--------------------------------------------------------------------------
    */

    public const TIPO_INGRESO = 'INGRESO';
    public const TIPO_EGRESO = 'EGRESO';

    public const TIPOS_VALIDOS = [
        self::TIPO_INGRESO,
        self::TIPO_EGRESO,
    ];

    /*
    |--------------------------------------------------------------------------
    | Asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'entidad_id',
        'tipo',
        'nombre',
        'descripcion',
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
     * Entidad propietaria de la categoría.
     */
    public function entidad(): BelongsTo
    {
        return $this->belongsTo(
            Entidad::class,
            'entidad_id'
        );
    }

    /**
     * Conceptos financieros de esta categoría.
     */
    public function conceptos(): HasMany
    {
        return $this->hasMany(
            ConceptoFinanciero::class,
            'categoria_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Comprueba si la categoría está activa.
     */
    public function estaActiva(): bool
    {
        return $this->activo === true;
    }

    /**
     * Comprueba si es una categoría de ingreso.
     */
    public function esIngreso(): bool
    {
        return $this->tipo === self::TIPO_INGRESO;
    }

    /**
     * Comprueba si es una categoría de egreso.
     */
    public function esEgreso(): bool
    {
        return $this->tipo === self::TIPO_EGRESO;
    }

    /**
     * Comprueba si el tipo es válido.
     */
    public static function esTipoValido(string $tipo): bool
    {
        return in_array(
            $tipo,
            self::TIPOS_VALIDOS,
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Categorías activas.
     */
    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Categorías pertenecientes a una entidad.
     */
    public function scopeDeEntidad($query, int $entidadId)
    {
        return $query->where('entidad_id', $entidadId);
    }

    /**
     * Filtrar categorías por tipo.
     */
    public function scopeDeTipo($query, string $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    /**
     * Obtener categorías de ingresos.
     */
    public function scopeIngresos($query)
    {
        return $query->where(
            'tipo',
            self::TIPO_INGRESO
        );
    }

    /**
     * Obtener categorías de egresos.
     */
    public function scopeEgresos($query)
    {
        return $query->where(
            'tipo',
            self::TIPO_EGRESO
        );
    }

    /**
     * Buscar categorías por nombre.
     */
    public function scopeBuscar($query, string $termino)
    {
        return $query->where(
            'nombre',
            'LIKE',
            "%{$termino}%"
        );
    }
}
