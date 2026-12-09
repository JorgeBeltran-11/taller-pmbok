<?php

namespace App\Services;

use App\Enums\EstadoSolicitud;
use App\Models\Proyecto;
use App\Models\SolicitudFase;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;

class SolicitudFaseService
{
    public function __construct(
        private readonly ProyectoService $proyectos,
        private readonly AuditoriaService $auditoria,
    ) {}

    /**
     * @return Collection<int, SolicitudFase>
     */
    public function pendientes(): Collection
    {
        return SolicitudFase::query()
            ->where('estado', EstadoSolicitud::Pendiente->value)
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * @return Collection<int, SolicitudFase>
     */
    public function resueltas(int $limite = 20): Collection
    {
        return SolicitudFase::query()
            ->where('estado', '!=', EstadoSolicitud::Pendiente->value)
            ->orderBy('updated_at', 'desc')
            ->limit($limite)
            ->get();
    }

    public function pendienteDe(Proyecto $proyecto): ?SolicitudFase
    {
        return SolicitudFase::query()
            ->where('proyecto_id', $proyecto->id)
            ->where('estado', EstadoSolicitud::Pendiente->value)
            ->first();
    }

    public function solicitar(User $actor, Proyecto $proyecto): SolicitudFase
    {
        if ($this->pendienteDe($proyecto) !== null) {
            throw new DomainException('Ya hay una solicitud de cambio de fase pendiente para este proyecto.');
        }

        $destino = $this->proyectos->verificarPuedeAvanzar($proyecto);

        $solicitud = SolicitudFase::create([
            'proyecto_id' => $proyecto->id,
            'proyecto_codigo' => $proyecto->codigo,
            'solicitante_id' => $actor->id,
            'solicitante_nombre' => $actor->name,
            'fase_origen' => $proyecto->fase,
            'fase_destino' => $destino,
            'estado' => EstadoSolicitud::Pendiente,
            'comentario' => '',
        ]);

        $this->auditoria->registrar($actor, 'crear', 'solicitud', $solicitud->id, "Solicitud de paso a {$destino->etiqueta()} en {$proyecto->codigo}");

        return $solicitud;
    }

    public function aprobar(User $actor, SolicitudFase $solicitud, string $comentario): SolicitudFase
    {
        $this->exigirPendiente($solicitud);
        $comentario = $this->exigirComentario($comentario);

        $proyecto = Proyecto::find($solicitud->proyecto_id);
        if ($proyecto === null || $proyecto->fase !== $solicitud->fase_origen) {
            throw new DomainException('El proyecto cambió de fase o ya no existe; la solicitud no puede aprobarse.');
        }

        $this->proyectos->avanzarFase($actor, $proyecto);

        $solicitud->estado = EstadoSolicitud::Aprobada;
        $solicitud->comentario = $comentario;
        $solicitud->resuelto_por = $actor->name;
        $solicitud->resuelto_en = now()->toIso8601String();
        $solicitud->save();

        $this->auditoria->registrar($actor, 'actualizar', 'solicitud', $solicitud->id, "Solicitud aprobada en {$solicitud->proyecto_codigo} por {$actor->name}");

        return $solicitud;
    }

    public function rechazar(User $actor, SolicitudFase $solicitud, string $comentario): SolicitudFase
    {
        $this->exigirPendiente($solicitud);
        $comentario = $this->exigirComentario($comentario);

        $solicitud->estado = EstadoSolicitud::Rechazada;
        $solicitud->comentario = $comentario;
        $solicitud->resuelto_por = $actor->name;
        $solicitud->resuelto_en = now()->toIso8601String();
        $solicitud->save();

        $this->auditoria->registrar($actor, 'actualizar', 'solicitud', $solicitud->id, "Solicitud rechazada en {$solicitud->proyecto_codigo}");

        return $solicitud;
    }

    /**
     * La aprobación y el rechazo siempre registran un comentario (spec 003).
     *
     * @throws DomainException
     */
    private function exigirComentario(string $comentario): string
    {
        $comentario = trim($comentario);
        if ($comentario === '') {
            throw new DomainException('Escribe un comentario para registrar la decisión.');
        }

        return $comentario;
    }

    private function exigirPendiente(SolicitudFase $solicitud): void
    {
        if ($solicitud->estado !== EstadoSolicitud::Pendiente) {
            throw new DomainException('La solicitud ya fue resuelta.');
        }
    }
}
