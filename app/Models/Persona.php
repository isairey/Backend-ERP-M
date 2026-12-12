
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Persona extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Tabla asociada.
     */
    protected $table = 'personas';

    /**
     * Atributos asignables masivamente.
     */
    protected $fillable = [
        'curp',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'fecha_nacimiento',
        'sexo',
        'lugar_nacimiento',
        'telefono',
        'correo',
    ];

    /**
     * Conversión de atributos.
     */
    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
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
     * Usuarios asociados a esta persona.
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'persona_id');
    }

    /**
     * Registros de habitante asociados a esta persona.
     */
    public function habitantes(): HasMany
    {
        return $this->hasMany(Habitante::class, 'persona_id');
    }

    /**
     * Relaciones familiares donde esta persona es el origen.
     */
    public function relacionesFamiliaresOrigen(): HasMany
    {
        return $this->hasMany(
            RelacionFamiliar::class,
            'persona_origen_id'
        );
    }

    /**
     * Relaciones familiares donde esta persona es el destino.
     */
    public function relacionesFamiliaresDestino(): HasMany
    {
        return $this->hasMany(
            RelacionFamiliar::class,
            'persona_destino_id'
        );
    }

    /**
     * Autoridades vinculadas a esta persona.
     */
    public function autoridadesPeriodo(): HasMany
    {
        return $this->hasMany(
            AutoridadPeriodo::class,
            'persona_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Obtiene el nombre completo.
     */
    public function nombreCompleto(): string
    {
        return trim(implode(' ', array_filter([
            $this->nombres,
            $this->apellido_paterno,
            $this->apellido_materno,
        ])));
    }

    /**
     * Obtiene las iniciales.
     */
    public function iniciales(): string
    {
        return collect([
            $this->nombres,
            $this->apellido_paterno,
            $this->apellido_materno,
        ])
            ->filter()
            ->map(fn ($nombre) => mb_substr($nombre, 0, 1))
            ->implode('');
    }

    /**
     * Calcula la edad sin almacenarla en la base de datos.
     */
    public function edad(): ?int
    {
        if (!$this->fecha_nacimiento) {
            return null;
        }

        return $this->fecha_nacimiento->age;
    }

    /**
     * Verifica si tiene CURP registrada.
     */
    public function tieneCurp(): bool
    {
        return !empty($this->curp);
    }

    /**
     * Obtiene el nombre completo como atributo.
     */
    public function getNombreCompletoAttribute(): string
    {
        return $this->nombreCompleto();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Busca personas por nombre, apellidos o CURP.
     */
    public function scopeBuscar($query, string $termino)
    {
        return $query->where(function ($q) use ($termino) {
            $q->where('nombres', 'LIKE', "%{$termino}%")
                ->orWhere('apellido_paterno', 'LIKE', "%{$termino}%")
                ->orWhere('apellido_materno', 'LIKE', "%{$termino}%")
                ->orWhere('curp', 'LIKE', "%{$termino}%");
        });
    }

    /**
     * Personas que tienen CURP registrada.
     */
    public function scopeConCurp($query)
    {
        return $query->whereNotNull('curp');
    }

    /**
     * Personas sin CURP registrada.
     */
    public function scopeSinCurp($query)
    {
        return $query->whereNull('curp');
    }
}




/*
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Persona extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'personas';

    protected $fillable = [
        'curp',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'fecha_nacimiento',
        'sexo',
        'lugar_nacimiento',
        'telefono',
        'correo',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'persona_id');
    }

    public function habitantes(): HasMany
    {
        return $this->hasMany(Habitante::class, 'persona_id');
    }

    public function relacionesFamiliaresOrigen(): HasMany
    {
        return $this->hasMany(
            RelacionFamiliar::class,
            'persona_origen_id'
        );
    }

    public function relacionesFamiliaresDestino(): HasMany
    {
        return $this->hasMany(
            RelacionFamiliar::class,
            'persona_destino_id'
        );
    }

    public function autoridadesPeriodo(): HasMany
    {
        return $this->hasMany(
            AutoridadPeriodo::class,
            'persona_id'
        );
    }

    

    public function nombreCompleto(): string
    {
        return trim(implode(' ', array_filter([
            $this->nombres,
            $this->apellido_paterno,
            $this->apellido_materno,
        ])));
    }

    public function iniciales(): string
    {
        return collect([
            $this->nombres,
            $this->apellido_paterno,
            $this->apellido_materno,
        ])
            ->filter(fn ($nombre) => filled($nombre))
            ->map(fn ($nombre) => mb_strtoupper(mb_substr(trim($nombre), 0, 1)))
            ->implode('');
    }

    public function edad(): ?int
    {
        return $this->fecha_nacimiento?->age;
    }

    public function tieneCurp(): bool
    {
        return filled($this->curp);
    }

    

    public function getNombreCompletoAttribute(): string
    {
        return $this->nombreCompleto();
    }

    
    public function scopeBuscar(Builder $query, string $termino): Builder
    {
        return $query->where(function (Builder $q) use ($termino) {
            $q->where('nombres', 'LIKE', "%{$termino}%")
                ->orWhere('apellido_paterno', 'LIKE', "%{$termino}%")
                ->orWhere('apellido_materno', 'LIKE', "%{$termino}%")
                ->orWhere('curp', 'LIKE', "%{$termino}%");
        });
    }

    public function scopeConCurp(Builder $query): Builder
    {
        return $query->whereNotNull('curp')
            ->where('curp', '<>', '');
    }

    public function scopeSinCurp(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('curp')
                ->orWhere('curp', '');
        });
    }
}
*/