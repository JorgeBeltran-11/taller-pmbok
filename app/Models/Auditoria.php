<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $usuario_id
 * @property string $usuario_nombre
 * @property string $accion
 * @property string $entidad
 * @property string|null $entidad_id
 * @property string $detalle
 */
class Auditoria extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'auditorias';

    /** @var list<string> */
    protected $fillable = ['usuario_id', 'usuario_nombre', 'accion', 'entidad', 'entidad_id', 'detalle'];
}
