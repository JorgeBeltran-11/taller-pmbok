<?php

namespace App\Http\Controllers;

use App\Enums\Perspectiva;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\CmiService;
use App\Services\ProyectoService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CmiController extends Controller
{
    public function __construct(
        private readonly ProyectoService $proyectos,
        private readonly CmiService $cmi,
    ) {}

    public function __invoke(Request $request): View
    {
        /** @var User $usuario */
        $usuario = $request->user();
        $visibles = $this->proyectos->visiblesPara($usuario);

        return view('cmi.index', [
            'resumen' => $this->cmi->resumen($visibles),
            'detalle' => $visibles->map(fn (Proyecto $p): array => [
                'proyecto' => $p,
                'indicadores' => $this->cmi->indicadoresDe($p),
            ]),
        ]);
    }

    /** Descarga los indicadores en CSV con separador «;», listo para abrir en Excel. */
    public function exportar(Request $request): StreamedResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();
        $visibles = $this->proyectos->visiblesPara($usuario);

        return response()->streamDownload(function () use ($visibles): void {
            $salida = fopen('php://output', 'w');
            if ($salida === false) {
                return;
            }
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, ['Código', 'Proyecto', 'Fase', 'Estado', 'Perspectiva', 'Indicador', 'Meta', 'Actual', 'Unidad', 'Cumplimiento (%)', 'Semáforo'], ';');

            foreach ($visibles as $proyecto) {
                foreach ($this->cmi->indicadoresDe($proyecto) as $i) {
                    fputcsv($salida, [
                        $proyecto->codigo,
                        $proyecto->nombre,
                        $proyecto->fase->etiqueta(),
                        $proyecto->estado->etiqueta(),
                        Perspectiva::from($i['perspectiva'])->etiqueta(),
                        $i['nombre'],
                        $i['meta'],
                        $i['actual'],
                        $i['unidad'],
                        $i['cumplimiento'],
                        $i['semaforo'],
                    ], ';');
                }
            }

            fclose($salida);
        }, 'cmi-portafolio.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
