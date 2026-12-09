@extends('layouts.app')
@section('titulo', 'Proyectos')
@section('contenido')
<div class="cabecera">
    <div><h1>Proyectos</h1><p class="sub">{{ auth()->user()->esSuperadmin() ? 'Portafolio completo.' : 'Los proyectos que gestionas.' }}</p></div>
    @if(auth()->user()->esSuperadmin())<a class="btn" href="{{ route('proyectos.crear') }}">Nuevo proyecto</a>@endif
</div>
<form class="tarjeta" method="GET" action="{{ route('proyectos.index') }}" role="search" aria-label="Filtrar proyectos">
    <div class="cols">
        <div>
            <label for="filtro-fase">Fase</label>
            <select id="filtro-fase" name="fase">
                <option value="">Todas las fases</option>
                @foreach($fases as $f)
                    <option value="{{ $f->value }}" @selected(($filtros['fase'] ?? '') === $f->value)>{{ $f->etiqueta() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filtro-estado">Estado</label>
            <select id="filtro-estado" name="estado">
                <option value="">Todos los estados</option>
                @foreach($estados as $e)
                    <option value="{{ $e->value }}" @selected(($filtros['estado'] ?? '') === $e->value)>{{ $e->etiqueta() }}</option>
                @endforeach
            </select>
        </div>
        @if(auth()->user()->esSuperadmin())
        <div>
            <label for="filtro-gerente">Gerente</label>
            <select id="filtro-gerente" name="gerente">
                <option value="">Todos los gerentes</option>
                @foreach($gerentes as $g)
                    <option value="{{ $g->id }}" @selected(($filtros['gerente'] ?? '') === $g->id)>{{ $g->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
    </div>
    <div class="acciones" style="margin-top:.75rem">
        <button class="btn" type="submit">Filtrar</button>
        @if($filtros !== [])<a class="btn btn--sec" href="{{ route('proyectos.index') }}">Quitar filtros</a>@endif
    </div>
</form>

<p class="sub" role="status">{{ $proyectos->count() }} {{ $proyectos->count() === 1 ? 'proyecto' : 'proyectos' }}{{ $filtros !== [] ? ' con los filtros aplicados' : '' }}.</p>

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
        <tr><td colspan="7" class="vacio">
            @if($filtros !== [])
                Ningún proyecto coincide con los filtros. <a href="{{ route('proyectos.index') }}">Quitar filtros</a>
            @else
                No hay proyectos para mostrar.
            @endif
        </td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
