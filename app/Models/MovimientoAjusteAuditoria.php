
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoAjusteAuditoria extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Configuración de tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'movimiento_ajustes_auditoria';

    /**
     * La tabla no utiliza created_at ni updated_at.
     * Utiliza fecha_solicitud y fecha_resolucion.
     */
    public $timestamps = false;

    /*
    |--------------------------------------------------------------------------
    | Tipos de operación
    |--------------------------------------------------------------------------
    */

    public const OPERACION_CORRECCION = 'CORRECCION';
    public const OPERACION_CANCELACION = 'CANCELACION';

    public const TIPOS_OPERACION_VALIDOS = [
        self::OPERACION_CORRECCION,
        self::OPERACION_CANCELACION,
    ];

    /*
    |--------------------------------------------------------------------------
    | Estados de solicitud
    |--------------------------------------------------------------------------
    */

    public const ESTATUS_PENDIENTE = 'PENDIENTE';
    public const ESTATUS_APROBADA = 'APROBADA';
    public const ESTATUS_RECHAZADA = 'RECHAZADA';

    public const ESTATUS_VALIDOS = [
        self::ESTATUS_PENDIENTE,
        self::ESTATUS_APROBADA,
        self::ESTATUS_RECHAZADA,
    ];

    /*
    |--------------------------------------------------------------------------
    | Asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'movimiento_id',
        'tipo_operacion',
        'estatus_solicitud',
        'motivo',
        'datos_propuestos_json',
        'usuario_solicita_id',
        'usuario_autoriza_id',
        'comentario_autorizacion',
        'fecha_solicitud',
        'fecha_resolucion',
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
            'datos_propuestos_json' => 'array',
            'usuario_solicita_id' => 'integer',
            'usuario_autoriza_id' => 'integer',
            'fecha_solicitud' => 'datetime',
            'fecha_resolucion' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Movimiento financiero al que corresponde la solicitud.
     */
    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(
            MovimientoFinanciero::class,
            'movimiento_id'
        );
    }

    /**
     * Usuario que solicita la corrección o cancelación.
     */
    public function usuarioSolicita(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'usuario_solicita_id'
        );
    }

    /**
     * Usuario que autoriza o rechaza la solicitud.
     */
    public function usuarioAutoriza(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'usuario_autoriza_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos auxiliares
    |--------------------------------------------------------------------------
    */

    /**
     * Comprueba si la operación es una corrección.
     */
    public function esCorreccion(): bool
    {
        return $this->tipo_operacion === self::OPERACION_CORRECCION;
    }

    /**
     * Comprueba si la operación es una cancelación.
     */
    public function esCancelacion(): bool
    {
        return $this->tipo_operacion === self::OPERACION_CANCELACION;
    }

    /**
     * Comprueba si la solicitud está pendiente.
     */
    public function estaPendiente(): bool
    {
        return $this->estatus_solicitud === self::ESTATUS_PENDIENTE;
    }

    /**
     * Comprueba si la solicitud fue aprobada.
     */
    public function estaAprobada(): bool
    {
        return $this->estatus_solicitud === self::ESTATUS_APROBADA;
    }

    /**
     * Comprueba si la solicitud fue rechazada.
     */
    public function estaRechazada(): bool
    {
        return $this->estatus_solicitud === self::ESTATUS_RECHAZADA;
    }

    /**
     * Comprueba si ya fue resuelta.
     */
    public function estaResuelta(): bool
    {
        return in_array(
            $this->estatus_solicitud,
            [
                self::ESTATUS_APROBADA,
                self::ESTATUS_RECHAZADA,
            ],
            true
        );
    }

    /**
     * Comprueba si tiene datos propuestos.
     */
    public function tieneDatosPropuestos(): bool
    {
        return !empty($this->datos_propuestos_json);
    }

    /**
     * Comprueba si tiene un usuario autorizador asignado.
     */
    public function tieneUsuarioAutorizador(): bool
    {
        return $this->usuario_autoriza_id !== null;
    }

    /**
     * Comprueba si tiene comentario de autorización.
     */
    public function tieneComentarioAutorizacion(): bool
    {
        return !empty($this->comentario_autorizacion);
    }

    /**
     * Valida el tipo de operación.
     */
    public static function esTipoOperacionValido(string $tipo): bool
    {
        return in_array(
            $tipo,
            self::TIPOS_OPERACION_VALIDOS,
            true
        );
    }

    /**
     * Valida el estatus de la solicitud.
     */
    public static function esEstatusValido(string $estatus): bool
    {
        return in_array(
            $estatus,
            self::ESTATUS_VALIDOS,
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Solicitudes pendientes.
     */
    public function scopePendientes($query)
    {
        return $query->where(
            'estatus_solicitud',
            self::ESTATUS_PENDIENTE
        );
    }

    /**
     * Solicitudes aprobadas.
     */
    public function scopeAprobadas($query)
    {
        return $query->where(
            'estatus_solicitud',
            self::ESTATUS_APROBADA
        );
    }

    /**
     * Solicitudes rechazadas.
     */
    public function scopeRechazadas($query)
    {
        return $query->where(
            'estatus_solicitud',
            self::ESTATUS_RECHAZADA
        );
    }

    /**
     * Solicitudes de un movimiento financiero.
     */
    public function scopeDeMovimiento($query, int $movimientoId)
    {
        return $query->where(
            'movimiento_id',
            $movimientoId
        );
    }

    /**
     * Solicitudes realizadas por un usuario.
     */
    public function scopeSolicitadasPor($query, int $usuarioId)
    {
        return $query->where(
            'usuario_solicita_id',
            $usuarioId
        );
    }

    /**
     * Solicitudes por tipo de operación.
     */
    public function scopeDeTipoOperacion($query, string $tipo)
    {
        return $query->where(
            'tipo_operacion',
            $tipo
        );
    }
}
