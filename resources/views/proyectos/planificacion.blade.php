@extends('layouts.app')
@section('titulo', 'Planificación · '.$proyecto->codigo)
@section('contenido')
<div class="cabecera">
    <div>
        <h1>Planificación y ejecución · {{ $proyecto->codigo }}</h1>
        <p class="sub">{{ $proyecto->nombre }} · tablero Kanban, cronograma Gantt y matriz RACI.</p>
    </div>
    <div class="acciones"><a class="btn btn--sec" href="{{ route('proyectos.mostrar', $proyecto->id) }}">← Volver al proyecto</a></div>
</div>

@if($proyecto->estaArchivado())
<p class="aviso aviso--error" role="status"><strong>Proyecto archivado.</strong> Solo se puede consultar.</p>
@endif

<section class="tarjeta" aria-labelledby="t-kanban">
    <h2 id="t-kanban">Tablero Kanban</h2>
    <p class="sub">Mueve cada tarea entre columnas con los botones; no hace falta arrastrar.</p>
    <div class="kanban">
        @foreach($estados as $clave => $etiqueta)
        <section class="kanban__col" aria-labelledby="col-{{ $clave }}">
            <h3 id="col-{{ $clave }}">{{ $etiqueta }} <span class="insignia">{{ count($tablero[$clave]) }}</span></h3>
            @forelse($tablero[$clave] as $t)
            <article class="kanban__tarea">
                <p class="font-semibold">{{ $t['hito'] ? '◆ ' : '' }}{{ $t['nombre'] }}</p>
                <p class="demo">{{ $t['responsable'] ?: 'Sin responsable' }} · {{ $t['inicio'] }}@if($t['fin'] !== $t['inicio']) → {{ $t['fin'] }}@endif</p>
                @can('gestionar', $proyecto)
                <div class="acciones">
                    @foreach($estados as $destino => $etiquetaDestino)
                        @if($destino !== $clave)
                        <form method="POST" action="{{ route('tareas.mover', [$proyecto->id, $t['id']]) }}">@csrf<input type="hidden" name="estado" value="{{ $destino }}"><button class="btn btn--sec btn--chico" type="submit">{{ $destino === 'hecha' ? '✓ ' : '' }}{{ $etiquetaDestino }}</button></form>
                        @endif
                    @endforeach
                    <form method="POST" action="{{ route('tareas.eliminar', [$proyecto->id, $t['id']]) }}" onsubmit="return confirm('¿Eliminar esta tarea?')">@csrf @method('DELETE')<button class="btn btn--peligro btn--chico" type="submit">Quitar</button></form>
                </div>
                @endcan
            </article>
            @empty
            <p class="vacio">Sin tareas.</p>
            @endforelse
        </section>
        @endforeach
    </div>

    @can('gestionar', $proyecto)
    <h3 style="margin-top:1.25rem">Agregar tarea o hito</h3>
    <form method="POST" action="{{ route('tareas.guardar', $proyecto->id) }}" novalidate>
        @csrf
        <div class="cols">
            <div><label for="tar-nombre">Nombre</label><input id="tar-nombre" name="nombre" value="{{ old('nombre') }}" required>@error('nombre')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="tar-resp">Responsable</label><input id="tar-resp" name="responsable" value="{{ old('responsable') }}"></div>
            <div><label for="tar-inicio">Inicio (AAAA-MM-DD)</label><input id="tar-inicio" name="inicio" type="date" value="{{ old('inicio') }}" required>@error('inicio')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="tar-fin">Fin (AAAA-MM-DD)</label><input id="tar-fin" name="fin" type="date" value="{{ old('fin') }}" required>@error('fin')<p class="error">{{ $message }}</p>@enderror</div>
        </div>
        <p><label class="recordar"><input type="checkbox" name="hito" value="1" @checked(old('hito'))> Es un hito (sin duración)</label></p>
        <p><button class="btn" type="submit">Agregar tarea</button></p>
    </form>
    @endcan
</section>

<section class="tarjeta" aria-labelledby="t-gantt">
    <h2 id="t-gantt">Cronograma (Gantt)</h2>
    @if($gantt)
    <p class="sub">Del {{ $gantt['inicio'] }} al {{ $gantt['fin'] }} ({{ $gantt['dias'] }} días). Los hitos se marcan con ◆.</p>
    <div class="tabla"><table class="gantt">
        <thead><tr><th scope="col">Tarea</th><th scope="col">Responsable</th><th scope="col">Fechas</th><th scope="col">Línea de tiempo</th></tr></thead>
        <tbody>
        @foreach($gantt['filas'] as $f)
            <tr>
                <th scope="row">{{ $f['hito'] ? '◆ ' : '' }}{{ $f['nombre'] }}</th>
                <td>{{ $f['responsable'] ?: '—' }}</td>
                <td>{{ $f['inicio'] }}@if($f['fin'] !== $f['inicio']) → {{ $f['fin'] }}@endif</td>
                <td class="gantt__pista">
                    <div class="gantt__barra gantt__barra--{{ $f['estado'] }}" style="left:{{ $f['izquierda'] }}%;width:{{ $f['ancho'] }}%" role="img" aria-label="{{ $f['nombre'] }}: {{ $f['inicio'] }} a {{ $f['fin'] }}, {{ $estados[$f['estado']] ?? $f['estado'] }}"></div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <p class="demo">Color de la barra: gris = por hacer, azul = en curso, verde = hecha (el estado también figura en el texto alternativo).</p>
    @else
    <p class="vacio">Aún no hay tareas. Agrega la primera en el tablero para ver el cronograma.</p>
    @endif
</section>

<section class="tarjeta" aria-labelledby="t-raci">
    <h2 id="t-raci">Matriz RACI</h2>
    <p class="sub">R = Responsable, A = Aprobador (uno por actividad), C = Consultado, I = Informado.</p>
    <div class="tabla"><table>
        <thead><tr><th scope="col">Actividad</th>@foreach($roles as $rol)<th scope="col">{{ $rol }}</th>@endforeach<th scope="col"><span class="salto">Acciones</span></th></tr></thead>
        <tbody>
        @forelse($filasRaci as $fila)
            <tr>
                <th scope="row">{{ $fila['actividad'] }}</th>
                @foreach($roles as $clave => $rol)<td>{{ $fila['asignaciones'][$clave] ?: '—' }}</td>@endforeach
                <td>@can('gestionar', $proyecto)<form method="POST" action="{{ route('raci.eliminar', [$proyecto->id, $fila['id']]) }}" onsubmit="return confirm('¿Quitar esta actividad?')">@csrf @method('DELETE')<button class="btn btn--peligro btn--chico" type="submit">Quitar</button></form>@endcan</td>
            </tr>
        @empty
            <tr><td colspan="{{ count($roles) + 2 }}" class="vacio">Aún no hay actividades en la matriz RACI.</td></tr>
        @endforelse
        </tbody>
    </table></div>

    @can('gestionar', $proyecto)
    <h3 style="margin-top:1.25rem">Agregar actividad</h3>
    <form method="POST" action="{{ route('raci.guardar', $proyecto->id) }}" novalidate>
        @csrf
        <div class="cols">
            <div><label for="raci-act">Actividad</label><input id="raci-act" name="actividad" value="{{ old('actividad') }}" required>@error('actividad')<p class="error">{{ $message }}</p>@enderror</div>
            @foreach($roles as $clave => $rol)
            <div>
                <label for="raci-{{ $clave }}">{{ $rol }}</label>
                <select id="raci-{{ $clave }}" name="asignaciones[{{ $clave }}]">
                    <option value="">—</option>
                    @foreach($letras as $letra => $nombre)<option value="{{ $letra }}" @selected(old('asignaciones.'.$clave) === $letra)>{{ $letra }} · {{ $nombre }}</option>@endforeach
                </select>
            </div>
            @endforeach
        </div>
        @error('asignaciones')<p class="error">{{ $message }}</p>@enderror
        <p><button class="btn" type="submit">Agregar a la matriz</button></p>
    </form>
    @endcan
</section>
@endsection
