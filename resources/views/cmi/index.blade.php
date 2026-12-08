@extends('layouts.app')
@section('titulo', 'Cuadro de mando')
@section('contenido')
<div class="cabecera">
    <div>
        <h1>Cuadro de mando integral</h1>
        <p class="sub">Cumplimiento de los indicadores desde las cuatro perspectivas del CMI.</p>
    </div>
    <div class="acciones sin-imprimir">
        <a class="btn btn--sec" href="{{ route('cmi.exportar_xlsx') }}">Exportar a Excel (.xlsx)</a>
        <a class="btn btn--sec" href="{{ route('cmi.exportar_pdf') }}">Exportar a PDF</a>
        <a class="btn btn--sec" href="{{ route('cmi.exportar') }}">CSV</a>
        <button class="btn btn--sec" type="button" onclick="window.print()">Imprimir</button>
    </div>
</div>
<div class="rejilla">
    @foreach($resumen as $fila)
    <div class="kpi">
        <b>{{ $fila['promedio'] }} %</b>
        <span><strong>{{ $fila['perspectiva']->etiqueta() }}</strong><br>{{ $fila['perspectiva']->pregunta() }}</span>
        <div class="barra-prog barra-prog--{{ $fila['semaforo'] }}" role="img" aria-label="Cumplimiento {{ $fila['promedio'] }} por ciento"><i style="width:{{ $fila['promedio'] }}%"></i></div>
    </div>
    @endforeach
</div>
<section class="tarjeta">
    <h2>Cumplimiento por perspectiva</h2>
    <canvas id="grafica-cmi" height="90" role="img" aria-label="Gráfica de barras con el cumplimiento promedio por perspectiva del cuadro de mando integral"></canvas>
</section>

@forelse($detalle as $fila)
<section class="tarjeta">
    <h2><a href="{{ route('proyectos.mostrar', $fila['proyecto']->id) }}">{{ $fila['proyecto']->codigo }} · {{ $fila['proyecto']->nombre }}</a></h2>
    @if(count($fila['indicadores']) === 0)
        <p class="vacio">Sin indicadores definidos.</p>
    @else
    <div class="tabla"><table>
        <thead><tr><th scope="col">Perspectiva</th><th scope="col">Indicador</th><th scope="col">Meta</th><th scope="col">Actual</th><th scope="col">Cumplimiento</th></tr></thead>
        <tbody>
        @foreach($fila['indicadores'] as $i)
            <tr>
                <td>{{ \App\Enums\Perspectiva::from($i['perspectiva'])->etiqueta() }}</td>
                <td>{{ $i['nombre'] }}</td>
                <td>{{ $i['meta'] }} {{ $i['unidad'] }}</td>
                <td>{{ $i['actual'] }} {{ $i['unidad'] }}</td>
                <td><span class="insignia insignia--{{ $i['semaforo'] }}">{{ $i['cumplimiento'] }} %<span class="sr-only"> (semáforo {{ $i['semaforo'] }})</span></span></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @endif
</section>
@empty
<p class="vacio">No hay proyectos con indicadores todavía.</p>
@endforelse
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
    if (window.Chart) {
        const filas = @json(collect($resumen)->map(fn ($f) => ['etiqueta' => $f['perspectiva']->etiqueta(), 'valor' => $f['promedio']])->values());
        new Chart(document.getElementById('grafica-cmi'), {
            type: 'bar',
            data: {
                labels: filas.map(f => f.etiqueta),
                datasets: [{ label: 'Cumplimiento promedio (%)', data: filas.map(f => f.valor), backgroundColor: '#2563eb' }]
            },
            options: { scales: { y: { min: 0, max: 100 } }, plugins: { legend: { display: false } } }
        });
    }
</script>
@endpush
