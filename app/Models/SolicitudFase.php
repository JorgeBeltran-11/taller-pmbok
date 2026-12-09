<?php

namespace App\Models;

use App\Enums\EstadoSolicitud;
use App\Enums\Fase;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $proyecto_id
 * @property string $proyecto_codigo
 * @property string $solicitante_id
 * @property string $solicitante_nombre
 * @property Fase $fase_origen
 * @property Fase $fase_destino
 * @property EstadoSolicitud $estado
 * @property string|null $comentario
 * @property string|null $resuelto_por
 * @property string|null $resuelto_en
 */
class SolicitudFase extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'solicitudes_fase';

    /** @var list<string> */
    protected $fillable = [
        'proyecto_id', 'proyecto_codigo', 'solicitante_id', 'solicitante_nombre',
        'fase_origen', 'fase_destino', 'estado', 'comentario',
        'resuelto_por', 'resuelto_en',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fase_origen' => Fase::class,
            'fase_destino' => Fase::class,
            'estado' => EstadoSolicitud::class,
        ];
    }
}
