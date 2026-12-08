<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Support\Collection;

class AuditoriaService
{
    public function registrar(?User $actor, string $accion, string $entidad, ?string $entidadId, string $detalle): void
    {
        Auditoria::create([
            'usuario_id' => $actor === null ? '' : $actor->id,
            'usuario_nombre' => $actor === null ? 'Sistema' : $actor->name,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'detalle' => $detalle,
        ]);
    }

    /**
     * @return Collection<int, Auditoria>
     */
    public function recientes(int $limite = 100): Collection
    {
        return Auditoria::query()->orderBy('created_at', 'desc')->limit($limite)->get();
    }
}
