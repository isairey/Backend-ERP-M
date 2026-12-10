
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Entidad extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Tabla asociada.
     */
    protected $table = 'entidades';

    /**
     * Tipos de entidad permitidos.
     */
    public const TIPO_MUNICIPIO = 'MUNICIPIO';
    public const TIPO_AGENCIA_MUNICIPAL = 'AGENCIA_MUNICIPAL';
    public const TIPO_AGENCIA_POLICIA = 'AGENCIA_POLICIA';
    public const TIPO_COMUNIDAD = 'COMUNIDAD';
    public const TIPO_COLONIA = 'COLONIA';

    public const TIPOS_VALIDOS = [
        self::TIPO_MUNICIPIO,
        self::TIPO_AGENCIA_MUNICIPAL,
        self::TIPO_AGENCIA_POLICIA,
        self::TIPO_COMUNIDAD,
        self::TIPO_COLONIA,
    ];

    /**
     * Atributos asignables masivamente.
     */
    protected $fillable = [
        'entidad_padre_id',
        'nombre',
        'tipo',
        'clave_inegi',
        'logo_url',
        'lema',
        'direccion',
        'telefono',
        'email_oficial',
        'configuracion_json',
        'activo',
    ];

    /**
     * Conversión de atributos.
     */
    protected function casts(): array
    {
        return [
            'configuracion_json' => 'array',
            'activo' => 'boolean',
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
     * Entidad padre.
     */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'entidad_padre_id'
        );
    }

    /**
     * Entidades hijas.
     */
    public function hijas(): HasMany
    {
        return $this->hasMany(
            self::class,
            'entidad_padre_id'
        );
    }

    /**
     * Usuarios pertenecientes a esta entidad.
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'entidad_id');
    }

    /**
     * Habitantes registrados en esta entidad.
     */
    public function habitantes(): HasMany
    {
        return $this->hasMany(Habitante::class, 'entidad_id');
    }

    /**
     * Unidades territoriales de esta entidad.
     */
    public function unidadesTerritoriales(): HasMany
    {
        return $this->hasMany(
            UnidadTerritorial::class,
            'entidad_id'
        );
    }

    /**
     * Trámites de esta entidad.
     */
    public function tramites(): HasMany
    {
        return $this->hasMany(Tramite::class, 'entidad_id');
    }

    /**
     * Tipos de trámite configurados para esta entidad.
     */
    public function tiposTramite(): HasMany
    {
        return $this->hasMany(
            TipoTramite::class,
            'entidad_id'
        );
    }

    /**
     * Movimientos financieros de esta entidad.
     */
    public function movimientosFinancieros(): HasMany
    {
        return $this->hasMany(
            MovimientoFinanciero::class,
            'entidad_id'
        );
    }

    /**
     * Roles personalizados de esta entidad.
     */
    public function roles(): HasMany
    {
        return $this->hasMany(Rol::class, 'entidad_id');
    }

    /**
     * Módulos habilitados para esta entidad.
     */
    public function modulos(): BelongsToMany
    {
        return $this->belongsToMany(
            Modulo::class,
            'entidad_modulos',
            'entidad_id',
            'modulo_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Verifica si la entidad está activa.
     */
    public function estaActiva(): bool
    {
        return $this->activo === true;
    }

    /**
     * Verifica si es un municipio.
     */
    public function esMunicipio(): bool
    {
        return $this->tipo === self::TIPO_MUNICIPIO;
    }

    /**
     * Verifica si tiene una entidad padre.
     */
    public function tienePadre(): bool
    {
        return $this->entidad_padre_id !== null;
    }

    /**
     * Verifica si el tipo de entidad es válido.
     */
    public static function esTipoValido(string $tipo): bool
    {
        return in_array($tipo, self::TIPOS_VALIDOS, true);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Entidades activas.
     */
    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Filtrar por tipo.
     */
    public function scopeDeTipo($query, string $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    /**
     * Entidades raíz, sin padre.
     */
    public function scopeRaices($query)
    {
        return $query->whereNull('entidad_padre_id');
    }

    /**
     * Entidades hijas de una entidad específica.
     */
    public function scopeDePadre($query, int $entidadPadreId)
    {
        return $query->where(
            'entidad_padre_id',
            $entidadPadreId
        );
    }
}
