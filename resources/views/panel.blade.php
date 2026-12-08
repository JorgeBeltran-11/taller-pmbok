@extends('layouts.app')
@section('titulo', 'Panel')
@section('contenido')
<h1>Panel</h1>
<p class="sub">Resumen de {{ auth()->user()->esSuperadmin() ? 'todo el portafolio' : 'tus proyectos' }}.</p>

<div class="rejilla">
    <div class="kpi"><b>{{ $resumen['total'] }}</b><span>Proyectos</span></div>
    <div class="kpi"><b>{{ $resumen['activos'] }}</b><span>Activos</span></div>
    <div class="kpi"><b>${{ number_format($resumen['presupuesto'], 0, ',', '.') }}</b><span>Presupuesto total</span></div>
    @if($solicitudesPendientes !== null)
    <div class="kpi"><b>{{ $solicitudesPendientes }}</b><span><a href="{{ route('solicitudes.index') }}">Solicitudes pendientes</a></span></div>
    @endif
    <div class="kpi"><b>${{ number_format($resumen['costo'], 0, ',', '.') }}</b><span>Costo real acumulado</span></div>
</div>

<section class="tarjeta">
    <h2>Proyectos por fase</h2>
    <div class="rejilla" style="margin:0">
        @foreach(\App\Enums\Fase::cases() as $fase)
        <div class="kpi"><b>{{ $resumen['por_fase'][$fase->value] }}</b><span>{{ $fase->etiqueta() }}</span></div>
        @endforeach
    </div>
</section>

<section class="tarjeta">
    <h2>Cuadro de mando integral</h2>
    <div class="rejilla" style="margin:0">
        @foreach($cmi as $fila)
        <div class="kpi">
            <b>{{ $fila['promedio'] }} %</b>
            <span>{{ $fila['perspectiva']->etiqueta() }} ({{ $fila['total'] }} indicadores)</span>
            <div class="barra-prog barra-prog--{{ $fila['semaforo'] }}" role="img" aria-label="Cumplimiento {{ $fila['promedio'] }} por ciento"><i style="width:{{ $fila['promedio'] }}%"></i></div>
        </div>
        @endforeach
    </div>
</section>

<section class="tarjeta">
    <div class="cabecera"><h2>Proyectos recientes</h2><a class="btn btn--sec btn--chico" href="{{ route('proyectos.index') }}">Ver todos</a></div>
    @forelse($recientes as $p)
        <p><a href="{{ route('proyectos.mostrar', $p->id) }}"><strong>{{ $p->codigo }}</strong> · {{ $p->nombre }}</a> <span class="insignia">{{ $p->fase->etiqueta() }}</span></p>
    @empty
        <p class="vacio">Todavía no hay proyectos.</p>
    @endforelse
</section>
@endsection
