<?php

namespace App\Services;

use App\Models\Proyecto;
use App\Models\User;
use DomainException;
use Illuminate\Support\Str;

/**
 * Matriz RACI (Responsable, Aprobador, Consultado, Informado) por actividad.
 */
class RaciService
{
    public const ROLES = [
        'gerente' => 'Gerente de proyecto',
        'sponsor' => 'Sponsor',
        'equipo' => 'Equipo de desarrollo',
        'cliente' => 'Cliente',
    ];

    public const LETRAS = ['R' => 'Responsable', 'A' => 'Aprobador', 'C' => 'Consultado', 'I' => 'Informado'];

    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * @param  array<string, string|null>  $asignaciones  rol => letra (R, A, C, I) o vacío
     *
     * @throws DomainException
     */
    public function agregar(User $actor, Proyecto $proyecto, string $actividad, array $asignaciones): void
    {
        $proyecto->exigirEditable();

        $limpias = [];
        foreach (array_keys(self::ROLES) as $rol) {
            $letra = strtoupper((string) ($asignaciones[$rol] ?? ''));
            if ($letra !== '' && ! array_key_exists($letra, self::LETRAS)) {
                throw new DomainException('Las letras permitidas son R, A, C e I.');
            }
            $limpias[$rol] = $letra;
        }

        $aprobadores = count(array_filter($limpias, fn (string $l): bool => $l === 'A'));
        if ($aprobadores !== 1) {
            throw new DomainException('Cada actividad debe tener exactamente un Aprobador (A).');
        }
        if (! in_array('R', $limpias, true)) {
            throw new DomainException('Cada actividad debe tener al menos un Responsable (R).');
        }

        $filas = array_values($proyecto->raci ?? []);
        $filas[] = ['id' => (string) Str::uuid(), 'actividad' => $actividad, 'asignaciones' => $limpias];

        $proyecto->raci = $filas;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'crear', 'raci', $proyecto->id, "Actividad «{$actividad}» agregada a la matriz RACI de {$proyecto->codigo}");
    }

    /**
     * @throws DomainException
     */
    public function eliminar(User $actor, Proyecto $proyecto, string $filaId): void
    {
        $proyecto->exigirEditable();

        $filas = array_values($proyecto->raci ?? []);
        $restantes = array_values(array_filter($filas, fn (array $f): bool => $f['id'] !== $filaId));
        if (count($restantes) === count($filas)) {
            throw new DomainException('La actividad no existe en la matriz RACI.');
        }

        $proyecto->raci = $restantes;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'eliminar', 'raci', $proyecto->id, "Actividad eliminada de la matriz RACI de {$proyecto->codigo}");
    }
}
