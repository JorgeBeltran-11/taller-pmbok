<?php

namespace App\Http\Controllers;

use App\Enums\Perspectiva;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\CmiService;
use App\Services\PdfService;
use App\Services\ProyectoService;
use App\Services\XlsxService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CmiController extends Controller
{
    public function __construct(
        private readonly ProyectoService $proyectos,
        private readonly CmiService $cmi,
        private readonly XlsxService $xlsx,
        private readonly PdfService $pdf,
    ) {}

    private const ENCABEZADO = ['Código', 'Proyecto', 'Fase', 'Estado', 'Perspectiva', 'Indicador', 'Meta', 'Actual', 'Unidad', 'Cumplimiento (%)', 'Semáforo'];

    /**
     * Indicadores de los proyectos visibles, una fila por indicador.
     *
     * @return list<list<string|int|float>>
     */
    private function filas(Request $request): array
    {
        /** @var User $usuario */
        $usuario = $request->user();
        $filas = [];

        foreach ($this->proyectos->visiblesPara($usuario) as $proyecto) {
            foreach ($this->cmi->indicadoresDe($proyecto) as $i) {
                $filas[] = [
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
                ];
            }
        }

        return $filas;
    }

    /** Descarga el CMI como libro de Excel (.xlsx). */
    public function exportarXlsx(Request $request): Response
    {
        $contenido = $this->xlsx->generar([self::ENCABEZADO, ...$this->filas($request)]);

        return response($contenido, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="cmi-portafolio.xlsx"',
        ]);
    }

    /** Descarga el CMI como PDF. */
    public function exportarPdf(Request $request): Response
    {
        $lineas = [$this->fila(['Código', 'Proyecto', 'Fase', 'Perspectiva', 'Indicador', 'Meta', 'Actual', 'Cumpl. %', 'Semáforo'])];
        $lineas[] = str_repeat('-', 150);
        foreach ($this->filas($request) as $f) {
            $lineas[] = $this->fila([$f[0], $f[1], $f[2], $f[4], $f[5], $f[6], $f[7], $f[9], $f[10]]);
        }

        $contenido = $this->pdf->generar('Cuadro de mando integral · '.now()->format('d/m/Y H:i'), $lineas);

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="cmi-portafolio.pdf"',
        ]);
    }

    /**
     * @param  list<string|int|float>  $columnas
     */
    private function fila(array $columnas): string
    {
        $anchos = [8, 26, 14, 24, 36, 7, 7, 8, 9];
        $texto = '';
        foreach ($columnas as $indice => $valor) {
            $celda = mb_substr((string) $valor, 0, $anchos[$indice]);
            $texto .= $celda.str_repeat(' ', $anchos[$indice] - mb_strlen($celda) + 1);
        }

        return rtrim($texto);
    }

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
        $filas = $this->filas($request);

        return response()->streamDownload(function () use ($filas): void {
            $salida = fopen('php://output', 'w');
            if ($salida === false) {
                return;
            }
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, self::ENCABEZADO, ';');
            foreach ($filas as $fila) {
                fputcsv($salida, $fila, ';');
            }

            fclose($salida);
        }, 'cmi-portafolio.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
