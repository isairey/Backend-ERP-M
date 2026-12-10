
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoComprobante extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Configuración de tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'movimiento_comprobantes';

    /**
     * La tabla solamente tiene created_at.
     */
    public const UPDATED_AT = null;

    /*
    |--------------------------------------------------------------------------
    | Asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'movimiento_id',
        'nombre_original',
        'ruta_archivo',
        'tipo_mime',
        'tamano_bytes',
        'subido_por',
    ];

    /*
    |--------------------------------------------------------------------------
    | Conversiones
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'movimiento_id' => 'integer',
            'tamano_bytes' => 'integer',
            'subido_por' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Movimiento financiero al que pertenece el comprobante.
     */
    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(
            MovimientoFinanciero::class,
            'movimiento_id'
        );
    }

    /**
     * Usuario que subió el comprobante.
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
     * Obtiene el tamaño del archivo en KB.
     */
    public function obtenerTamanoKilobytes(): float
    {
        return round($this->tamano_bytes / 1024, 2);
    }

    /**
     * Obtiene el tamaño del archivo en MB.
     */
    public function obtenerTamanoMegabytes(): float
    {
        return round($this->tamano_bytes / 1048576, 2);
    }

    /**
     * Obtiene la extensión del archivo original.
     */
    public function obtenerExtension(): string
    {
        return strtolower(
            pathinfo($this->nombre_original, PATHINFO_EXTENSION)
        );
    }

    /**
     * Comprueba si el comprobante es una imagen.
     */
    public function esImagen(): bool
    {
        return str_starts_with($this->tipo_mime, 'image/');
    }

    /**
     * Comprueba si el comprobante es un PDF.
     */
    public function esPdf(): bool
    {
        return $this->tipo_mime === 'application/pdf';
    }

    /**
     * Comprueba si el comprobante es un documento.
     */
    public function esDocumento(): bool
    {
        return in_array(
            $this->tipo_mime,
            [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Comprobantes de un movimiento financiero.
     */
    public function scopeDeMovimiento($query, int $movimientoId)
    {
        return $query->where('movimiento_id', $movimientoId);
    }

    /**
     * Comprobantes subidos por un usuario.
     */
    public function scopeSubidosPor($query, int $usuarioId)
    {
        return $query->where('subido_por', $usuarioId);
    }

    /**
     * Comprobantes de imagen.
     */
    public function scopeImagenes($query)
    {
        return $query->where('tipo_mime', 'LIKE', 'image/%');
    }

    /**
     * Comprobantes PDF.
     */
    public function scopePdf($query)
    {
        return $query->where(
            'tipo_mime',
            'application/pdf'
        );
    }
}
