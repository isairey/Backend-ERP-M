
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TramiteEvidencia extends Model
{
    protected $table = 'tramite_evidencias';

    /**
     * La tabla solamente tiene created_at.
     * No existe updated_at en el SQL.
     */
    public const UPDATED_AT = null;

    protected $fillable = [
        'tramite_id',
        'nombre_original',
        'ruta_archivo',
        'tipo_mime',
        'tamano_bytes',
        'subido_por',
    ];

    protected function casts(): array
    {
        return [
            'tamano_bytes' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Trámite al que pertenece la evidencia.
     */
    public function tramite(): BelongsTo
    {
        return $this->belongsTo(
            Tramite::class,
            'tramite_id'
        );
    }

    /**
     * Usuario que subió la evidencia.
     */
    public function subidoPor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'subido_por'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Obtiene el tamaño del archivo en bytes.
     */
    public function obtenerTamanoBytes(): int
    {
        return $this->tamano_bytes;
    }

    /**
     * Obtiene el nombre original del archivo.
     */
    public function obtenerNombreOriginal(): string
    {
        return $this->nombre_original;
    }

    /**
     * Obtiene la ruta donde está almacenado el archivo.
     */
    public function obtenerRutaArchivo(): string
    {
        return $this->ruta_archivo;
    }
}
