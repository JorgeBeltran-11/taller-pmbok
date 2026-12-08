<?php

namespace App\Services;

use App\Enums\EstadoSolicitud;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Solicitudes de cambio de la línea base: al aprobarse actualizan el presupuesto o la fecha de fin
 * y suben la versión de la línea base, dejando el valor anterior y el nuevo en la auditoría.
 */
class CambioService
{
    public const TIPOS = ['presupuesto' => 'Presupuesto', 'fecha_fin' => 'Fecha de fin'];

    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function etiquetaDeTipo(string $tipo): string
    {
        return self::TIPOS[$tipo] ?? $tipo;
    }

    /**
     * @return Collection<int, SolicitudCambio>
     */
    public function pendientes(): Collection
    {
        return SolicitudCambio::query()->where('estado', EstadoSolicitud::Pendiente->value)->orderBy('created_at', 'asc')->get();
    }

    /**
     * @return Collection<int, SolicitudCambio>
     */
    public function resueltas(int $limite = 20): Collection
    {
        return SolicitudCambio::query()->where('estado', '!=', EstadoSolicitud::Pendiente->value)->orderBy('updated_at', 'desc')->limit($limite)->get();
    }

    /**
     * @return Collection<int, SolicitudCambio>
     */
    public function deProyecto(Proyecto $proyecto): Collection
    {
        return SolicitudCambio::query()->where('proyecto_id', $proyecto->id)->orderBy('created_at', 'desc')->get();
    }

    /**
     * @throws DomainException
     */
    public function solicitar(User $actor, Proyecto $proyecto, string $tipo, string $valorNuevo, string $justificacion): SolicitudCambio
    {
        $proyecto->exigirEditable();

        if (! array_key_exists($tipo, self::TIPOS)) {
            throw new DomainException('El tipo de cambio no es válido.');
        }

        $base = $proyecto->lineaBase();
        if ($tipo === 'presupuesto') {
            if (! is_numeric($valorNuevo) || (float) $valorNuevo <= 0) {
                throw new DomainException('El nuevo presupuesto debe ser un número mayor que cero.');
            }
            $nuevo = (string) (float) $valorNuevo;
            $anterior = (string) $base['presupuesto'];
        } else {
            $nuevo = $this->normalizarFecha($valorNuevo);
            $anterior = (string) ($base['fecha_fin'] ?? '');
        }

        if ($nuevo === $anterior) {
            throw new DomainException('El valor propuesto es igual al de la línea base vigente.');
        }

        $solicitud = SolicitudCambio::create([
            'proyecto_id' => $proyecto->id,
            'proyecto_codigo' => $proyecto->codigo,
            'solicitante_id' => $actor->id,
            'solicitante_nombre' => $actor->name,
            'tipo' => $tipo,
            'valor_anterior' => $anterior,
            'valor_nuevo' => $nuevo,
            'justificacion' => $justificacion,
            'estado' => EstadoSolicitud::Pendiente,
            'comentario' => '',
        ]);

        $this->auditoria->registrar($actor, 'crear', 'cambio', $solicitud->id, "Solicitud de cambio de {$this->etiquetaDeTipo($tipo)} en {$proyecto->codigo}: {$anterior} → {$nuevo}");

        return $solicitud;
    }

    /**
     * @throws DomainException
     */
    public function aprobar(User $actor, SolicitudCambio $solicitud, string $comentario = ''): SolicitudCambio
    {
        $this->exigirPendiente($solicitud);

        $proyecto = Proyecto::find($solicitud->proyecto_id);
        if ($proyecto === null) {
            throw new DomainException('El proyecto ya no existe; la solicitud no puede aprobarse.');
        }
        $proyecto->exigirEditable();

        $base = $proyecto->lineaBase();
        if ($solicitud->tipo === 'presupuesto') {
            $proyecto->presupuesto = (float) $solicitud->valor_nuevo;
            $base['presupuesto'] = (float) $solicitud->valor_nuevo;
        } else {
            $proyecto->fecha_fin = $solicitud->valor_nuevo;
            $base['fecha_fin'] = $solicitud->valor_nuevo;
        }
        $base['version']++;
        $base['actualizada_en'] = now()->toIso8601String();
        $proyecto->linea_base = $base;
        $proyecto->save();

        $solicitud->estado = EstadoSolicitud::Aprobada;
        $solicitud->comentario = $comentario;
        $solicitud->resuelto_por = $actor->name;
        $solicitud->resuelto_en = now()->toIso8601String();
        $solicitud->save();

        $this->auditoria->registrar(
            $actor,
            'actualizar',
            'linea_base',
            $proyecto->id,
            "Línea base de {$proyecto->codigo} actualizada a v{$base['version']}: {$this->etiquetaDeTipo($solicitud->tipo)} {$solicitud->valor_anterior} → {$solicitud->valor_nuevo} (aprobado por {$actor->name})",
        );

        return $solicitud;
    }

    /**
     * @throws DomainException
     */
    public function rechazar(User $actor, SolicitudCambio $solicitud, string $comentario = ''): SolicitudCambio
    {
        $this->exigirPendiente($solicitud);

        $solicitud->estado = EstadoSolicitud::Rechazada;
        $solicitud->comentario = $comentario;
        $solicitud->resuelto_por = $actor->name;
        $solicitud->resuelto_en = now()->toIso8601String();
        $solicitud->save();

        $this->auditoria->registrar($actor, 'actualizar', 'cambio', $solicitud->id, "Solicitud de cambio rechazada en {$solicitud->proyecto_codigo}: {$this->etiquetaDeTipo($solicitud->tipo)} {$solicitud->valor_anterior} → {$solicitud->valor_nuevo}");

        return $solicitud;
    }

    private function exigirPendiente(SolicitudCambio $solicitud): void
    {
        if ($solicitud->estado !== EstadoSolicitud::Pendiente) {
            throw new DomainException('La solicitud ya fue resuelta.');
        }
    }

    private function normalizarFecha(string $valor): string
    {
        try {
            $fecha = Carbon::createFromFormat('Y-m-d', $valor);
        } catch (Throwable) {
            $fecha = null;
        }

        if ($fecha === null || $fecha->format('Y-m-d') !== $valor) {
            throw new DomainException('La fecha debe ser válida y tener el formato AAAA-MM-DD.');
        }

        return $valor;
    }
}
