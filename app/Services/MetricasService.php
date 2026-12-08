<?php

namespace App\Services;

use App\Enums\Fase;
use App\Models\Proyecto;
use App\Models\SolicitudFase;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Genera las métricas en el formato de texto de Prometheus.
 */
class MetricasService
{
    public const CLAVE_PETICIONES = 'metricas.http_total';

    public const CLAVE_ERRORES = 'metricas.http_errores';

    public const CLAVE_MILISEGUNDOS = 'metricas.http_ms';

    public function __construct(
        private readonly HealthService $salud,
        private readonly CmiService $cmi,
    ) {}

    public function registrarPeticion(int $estado, float $milisegundos): void
    {
        Cache::increment(self::CLAVE_PETICIONES);
        Cache::increment(self::CLAVE_MILISEGUNDOS, (int) round($milisegundos));
        if ($estado >= 500) {
            Cache::increment(self::CLAVE_ERRORES);
        }
    }

    public function generar(): string
    {
        $lineas = [];
        $total = (int) Cache::get(self::CLAVE_PETICIONES, 0);
        $segundos = (int) Cache::get(self::CLAVE_MILISEGUNDOS, 0) / 1000;

        $this->metrica($lineas, 'pmbok_http_requests_total', 'counter', 'Peticiones HTTP atendidas.', [['', $total]]);
        $this->metrica($lineas, 'pmbok_http_errors_total', 'counter', 'Respuestas HTTP con error 5xx.', [['', (int) Cache::get(self::CLAVE_ERRORES, 0)]]);
        $this->metrica($lineas, 'pmbok_http_request_duration_seconds_sum', 'counter', 'Tiempo total de respuesta en segundos.', [['', $segundos]]);
        $this->metrica($lineas, 'pmbok_http_request_duration_seconds_count', 'counter', 'Cantidad de respuestas medidas.', [['', $total]]);

        $estado = $this->salud->estado();
        $this->metrica($lineas, 'pmbok_up', 'gauge', 'Sistema operativo (1) o degradado (0).', [['', $estado['estado'] === 'operativo' ? 1 : 0]]);
        $this->metrica($lineas, 'pmbok_mongodb_up', 'gauge', 'MongoDB responde (1) o falla (0).', [['', $estado['componentes']['mongodb'] === 'ok' ? 1 : 0]]);

        try {
            $this->metricasDeNegocio($lineas);
        } catch (Throwable) {
            // Si MongoDB no responde, se publican solo las métricas técnicas.
        }

        return implode("\n", $lineas)."\n";
    }

    /**
     * @param  list<string>  $lineas
     */
    private function metricasDeNegocio(array &$lineas): void
    {
        $proyectos = Proyecto::query()->get();

        $porFase = [];
        foreach (Fase::cases() as $fase) {
            $porFase[] = ['{fase="'.$fase->value.'"}', $proyectos->filter(fn (Proyecto $p): bool => $p->fase === $fase)->count()];
        }
        $this->metrica($lineas, 'pmbok_proyectos', 'gauge', 'Proyectos por fase del ciclo de vida.', $porFase);

        $cumplimiento = [];
        foreach ($this->cmi->resumen($proyectos) as $clave => $fila) {
            $cumplimiento[] = ['{perspectiva="'.$clave.'"}', $fila['promedio']];
        }
        $this->metrica($lineas, 'pmbok_cmi_cumplimiento_promedio', 'gauge', 'Cumplimiento promedio de indicadores por perspectiva (%).', $cumplimiento);

        $this->metrica($lineas, 'pmbok_usuarios_activos', 'gauge', 'Usuarios activos.', [['', User::query()->where('activo', true)->count()]]);
        $this->metrica($lineas, 'pmbok_solicitudes_pendientes', 'gauge', 'Solicitudes de cambio de fase pendientes.', [['', SolicitudFase::query()->where('estado', 'pendiente')->count()]]);
    }

    /**
     * @param  list<string>  $lineas
     * @param  list<array{0: string, 1: int|float}>  $valores
     */
    private function metrica(array &$lineas, string $nombre, string $tipo, string $ayuda, array $valores): void
    {
        $lineas[] = "# HELP {$nombre} {$ayuda}";
        $lineas[] = "# TYPE {$nombre} {$tipo}";
        foreach ($valores as [$etiquetas, $valor]) {
            $lineas[] = $nombre.$etiquetas.' '.$valor;
        }
    }
}
