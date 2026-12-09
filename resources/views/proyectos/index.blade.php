@extends('layouts.app')
@section('titulo', 'Proyectos')
@section('contenido')
<div class="cabecera">
    <div><h1>Proyectos</h1><p class="sub">{{ auth()->user()->esSuperadmin() ? 'Portafolio completo.' : 'Los proyectos que gestionas.' }}</p></div>
    @if(auth()->user()->esSuperadmin())<a class="btn" href="{{ route('proyectos.crear') }}">Nuevo proyecto</a>@endif
</div>
<div class="tabla">
<table>
    <caption class="salto">Lista de proyectos</caption>
    <thead><tr><th scope="col">Código</th><th scope="col">Nombre</th><th scope="col">Fase</th><th scope="col">Estado</th><th scope="col">Gerente</th><th scope="col">Presupuesto</th><th scope="col"><span class="salto">Acciones</span></th></tr></thead>
    <tbody>
    @forelse($proyectos as $p)
        <tr>
            <th scope="row">{{ $p->codigo }}</th>
            <td>{{ $p->nombre }}</td>
            <td><span class="insignia">{{ $p->fase->etiqueta() }}</span></td>
            <td>{{ $p->estado->etiqueta() }}</td>
            <td>{{ $p->gerente()?->name ?? '—' }}</td>
            <td>${{ number_format($p->presupuesto, 0, ',', '.') }}</td>
            <td><a class="btn btn--sec btn--chico" href="{{ route('proyectos.mostrar', $p->id) }}">Abrir</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="vacio">No hay proyectos para mostrar.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
