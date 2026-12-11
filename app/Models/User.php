
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use SoftDeletes;

    /**
     * Tabla asociada al modelo.
     */
    protected $table = 'usuarios';

    /**
     * Atributos asignables masivamente.
     */
    protected $fillable = [
        'entidad_id',
        'persona_id',
        'username',
        'email',
        'password',
        'activo',
        'ultimo_acceso',
    ];

    /**
     * Atributos ocultos en respuestas JSON.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Conversión de atributos.
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'ultimo_acceso' => 'datetime',
            'password' => 'hashed',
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
     * Entidad a la que pertenece el usuario.
     */
    public function entidad(): BelongsTo
    {
        return $this->belongsTo(Entidad::class, 'entidad_id');
    }

    /**
     * Datos personales asociados al usuario.
     */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    /**
     * Roles asignados al usuario.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Rol::class,
            'usuario_rol',
            'usuario_id',
            'rol_id'
        );
    }

    /**
     * Trámites registrados por el usuario.
     */
    public function tramitesRegistrados(): HasMany
    {
        return $this->hasMany(
            Tramite::class,
            'usuario_registro_id'
        );
    }

    /**
     * Trámites resueltos por el usuario.
     */
    public function tramitesResueltos(): HasMany
    {
        return $this->hasMany(
            Tramite::class,
            'usuario_resolucion_id'
        );
    }

    /**
     * Evidencias subidas por el usuario.
     */
    public function evidenciasSubidas(): HasMany
    {
        return $this->hasMany(
            TramiteEvidencia::class,
            'subido_por'
        );
    }

    /**
     * Historial de estados generado por el usuario.
     */
    public function historialTramites(): HasMany
    {
        return $this->hasMany(
            TramiteHistorialEstado::class,
            'usuario_id'
        );
    }

    /**
     * Autoridades vinculadas al usuario.
     */
    public function autoridades(): HasMany
    {
        return $this->hasMany(
            AutoridadPeriodo::class,
            'usuario_id'
        );
    }

    /**
     * Movimientos financieros registrados por el usuario.
     */
    public function movimientosFinancieros(): HasMany
    {
        return $this->hasMany(
            MovimientoFinanciero::class,
            'usuario_registro_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Verifica si el usuario está activo.
     */
    public function estaActivo(): bool
    {
        return $this->activo === true;
    }

    /**
     * Verifica si el usuario pertenece a una entidad.
     */
    public function perteneceAEntidad(int $entidadId): bool
    {
        return (int) $this->entidad_id === $entidadId;
    }

    /**
     * Obtiene el nombre de usuario.
     */
    public function obtenerNombreUsuario(): string
    {
        return $this->username;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Usuarios activos.
     */
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Usuarios de una entidad.
     */
    public function scopeDeEntidad($query, int $entidadId)
    {
        return $query->where('entidad_id', $entidadId);
    }
}
