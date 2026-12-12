
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatParentesco extends Model
{
    use HasFactory;

    /**
     * Tabla asociada.
     */
    protected $table = 'cat_parentescos';

    /**
     * Atributos asignables masivamente.
     */
    protected $fillable = [
        'nombre',
    ];

    /**
     * La tabla no utiliza created_at ni updated_at.
     */
    public $timestamps = false;

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Relaciones familiares asociadas a este parentesco.
     */
    public function relacionesFamiliares(): HasMany
    {
        return $this->hasMany(
            RelacionFamiliar::class,
            'parentesco_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Verifica si tiene un nombre registrado.
     */
    public function tieneNombre(): bool
    {
        return !empty($this->nombre);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Busca parentescos por nombre.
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
