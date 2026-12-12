
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RelacionFamiliar extends Model
{
    use HasFactory;

    /**
     * Tabla asociada.
     */
    protected $table = 'relaciones_familiares';

    /**
     * Atributos asignables masivamente.
     */
    protected $fillable = [
        'persona_origen_id',
        'persona_destino_id',
        'parentesco_id',
    ];

    /**
     * La tabla solamente utiliza created_at.
     */
    public $timestamps = false;

    /**
     * Conversión de atributos.
     */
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
     * Persona que origina la relación familiar.
     */
    public function personaOrigen(): BelongsTo
    {
        return $this->belongsTo(
            Persona::class,
            'persona_origen_id'
        );
    }

    /**
     * Persona que recibe la relación familiar.
     */
    public function personaDestino(): BelongsTo
    {
        return $this->belongsTo(
            Persona::class,
            'persona_destino_id'
        );
    }

    /**
     * Tipo de parentesco de la relación.
     */
    public function parentesco(): BelongsTo
    {
        return $this->belongsTo(
            CatParentesco::class,
            'parentesco_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Verifica si ambas personas son la misma.
     */
    public function esMismaPersona(): bool
    {
        return $this->persona_origen_id === $this->persona_destino_id;
    }

    /**
     * Obtiene el nombre completo de la persona de origen.
     */
    public function nombrePersonaOrigen(): ?string
    {
        return $this->personaOrigen?->nombre_completo;
    }

    /**
     * Obtiene el nombre completo de la persona de destino.
     */
    public function nombrePersonaDestino(): ?string
    {
        return $this->personaDestino?->nombre_completo;
    }

    /**
     * Obtiene el nombre del parentesco.
     */
    public function nombreParentesco(): ?string
    {
        return $this->parentesco?->nombre;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Busca relaciones de una persona como origen.
     */
    public function scopePorPersonaOrigen($query, int $personaId)
    {
        return $query->where('persona_origen_id', $personaId);
    }

    /**
     * Busca relaciones de una persona como destino.
     */
    public function scopePorPersonaDestino($query, int $personaId)
    {
        return $query->where('persona_destino_id', $personaId);
    }

    /**
     * Busca relaciones por tipo de parentesco.
     */
    public function scopePorParentesco($query, int $parentescoId)
    {
        return $query->where('parentesco_id', $parentescoId);
    }
}
