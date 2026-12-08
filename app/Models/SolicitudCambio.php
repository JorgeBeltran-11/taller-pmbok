<?php

namespace App\Models;

use App\Enums\EstadoSolicitud;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Solicitud de cambio de la línea base (presupuesto o fecha de fin).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $proyecto_codigo
 * @property string $solicitante_id
 * @property string $solicitante_nombre
 * @property string $tipo
 * @property string $valor_anterior
 * @property string $valor_nuevo
 * @property string $justificacion
 * @property EstadoSolicitud $estado
 * @property string|null $comentario
 * @property string|null $resuelto_por
 * @property string|null $resuelto_en
 */
class SolicitudCambio extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'solicitudes_cambio';

    /** @var list<string> */
    protected $fillable = [
        'proyecto_id', 'proyecto_codigo', 'solicitante_id', 'solicitante_nombre', 'tipo',
        'valor_anterior', 'valor_nuevo', 'justificacion', 'estado', 'comentario', 'resuelto_por', 'resuelto_en',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['estado' => EstadoSolicitud::class];
    }
}
