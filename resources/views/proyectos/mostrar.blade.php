@extends('layouts.app')
@section('titulo', $proyecto->codigo)
@section('contenido')
<div class="cabecera">
    <div>
        <h1>{{ $proyecto->codigo }} · {{ $proyecto->nombre }}</h1>
        <p class="sub">Gerente: {{ $gerente?->name ?? '—' }} · Estado: {{ $proyecto->estado->etiqueta() }}</p>
    </div>
    @if(auth()->user()->esSuperadmin())
    <div class="acciones">
        <a class="btn btn--sec" href="{{ route('proyectos.editar', $proyecto->id) }}">Editar</a>
        <form method="POST" action="{{ route('proyectos.eliminar', $proyecto->id) }}" onsubmit="return confirm('¿Eliminar este proyecto?')">@csrf @method('DELETE')<button class="btn btn--peligro" type="submit">Eliminar</button></form>
    </div>
    @endif
</div>

<section class="tarjeta" aria-labelledby="t-fases">
    <h2 id="t-fases">Fase del ciclo de vida</h2>
    <ol class="fases">
        @foreach(\App\Enums\Fase::cases() as $f)
            <li class="{{ $f === $proyecto->fase ? 'actual' : ($f->orden() < $proyecto->fase->orden() ? 'hecha' : '') }}" @if($f === $proyecto->fase) aria-current="step" @endif>{{ $f->etiqueta() }}</li>
        @endforeach
    </ol>
    <div class="acciones">
        <form method="POST" action="{{ route('proyectos.retroceder', $proyecto->id) }}">@csrf<button class="btn btn--sec" type="submit">← Fase anterior</button></form>
        <form method="POST" action="{{ route('proyectos.avanzar', $proyecto->id) }}">@csrf<button class="btn" type="submit">Avanzar de fase →</button></form>
    </div>
</section>

<section class="tarjeta" aria-labelledby="t-datos">
    <h2 id="t-datos">Datos generales</h2>
    <p>{{ $proyecto->descripcion ?: 'Sin descripción.' }}</p>
    <div class="rejilla" style="margin:0">
        <div class="kpi"><b>{{ $proyecto->fecha_inicio ?: '—' }}</b><span>Inicio</span></div>
        <div class="kpi"><b>{{ $proyecto->fecha_fin ?: '—' }}</b><span>Fin previsto</span></div>
        <div class="kpi"><b>${{ number_format($proyecto->presupuesto, 0, ',', '.') }}</b><span>Presupuesto</span></div>
        <div class="kpi"><b>${{ number_format($proyecto->costo_real, 0, ',', '.') }}</b><span>Costo real ({{ $proyecto->consumoPresupuesto() }} % del presupuesto)</span></div>
    </div>
</section>

<section class="tarjeta" aria-labelledby="t-dom">
    <h2 id="t-dom">Dominios de desempeño PMBOK 7</h2>
    <p class="sub">Evalúa de 1 (débil) a 5 (sólido) cómo va el proyecto en cada dominio.</p>
    <form method="POST" action="{{ route('proyectos.dominios', $proyecto->id) }}">
        @csrf @method('PUT')
        <div class="tabla"><table>
            <thead><tr><th scope="col">Dominio</th><th scope="col">Nivel (1-5)</th><th scope="col">Nota</th></tr></thead>
            <tbody>
            @foreach($dominios as $d)
                <tr>
                    <th scope="row"><label for="niv-{{ $d->value }}" style="margin:0">{{ $d->etiqueta() }}</label></th>
                    <td><input id="niv-{{ $d->value }}" name="dominios[{{ $d->value }}][nivel]" type="number" min="1" max="5" value="{{ $proyecto->dominios[$d->value]['nivel'] ?? '' }}" style="width:5rem"></td>
                    <td><input name="dominios[{{ $d->value }}][nota]" aria-label="Nota de {{ $d->etiqueta() }}" value="{{ $proyecto->dominios[$d->value]['nota'] ?? '' }}"></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        @error('dominios.*.nivel')<p class="error">{{ $message }}</p>@enderror
        <p><button class="btn" type="submit">Guardar evaluación</button></p>
    </form>
</section>

<section class="tarjeta" aria-labelledby="t-cmi">
    <h2 id="t-cmi">Indicadores del cuadro de mando (CMI)</h2>
    <div class="tabla"><table>
        <thead><tr><th scope="col">Perspectiva</th><th scope="col">Indicador</th><th scope="col">Meta</th><th scope="col">Actual</th><th scope="col">Cumplimiento</th><th scope="col"><span class="salto">Acciones</span></th></tr></thead>
        <tbody>
        @forelse($indicadores as $i)
            <tr>
                <td>{{ \App\Enums\Perspectiva::from($i['perspectiva'])->etiqueta() }}</td>
                <td>{{ $i['nombre'] }}</td>
                <td>{{ $i['meta'] }} {{ $i['unidad'] }}</td>
                <td>
                    <form method="POST" action="{{ route('indicadores.actualizar', [$proyecto->id, $i['id']]) }}" class="acciones">
                        @csrf @method('PUT')
                        <input name="actual" type="number" step="any" min="0" value="{{ $i['actual'] }}" aria-label="Valor actual de {{ $i['nombre'] }}" style="width:6rem">
                        <button class="btn btn--sec btn--chico" type="submit">Actualizar</button>
                    </form>
                </td>
                <td><span class="insignia insignia--{{ $i['semaforo'] }}">{{ $i['cumplimiento'] }} %</span></td>
                <td><form method="POST" action="{{ route('indicadores.eliminar', [$proyecto->id, $i['id']]) }}">@csrf @method('DELETE')<button class="btn btn--peligro btn--chico" type="submit">Quitar</button></form></td>
            </tr>
        @empty
            <tr><td colspan="6" class="vacio">Aún no hay indicadores. Agrega el primero abajo.</td></tr>
        @endforelse
        </tbody>
    </table></div>

    <h3 style="margin-top:1.25rem">Agregar indicador</h3>
    <form method="POST" action="{{ route('indicadores.guardar', $proyecto->id) }}" novalidate>
        @csrf
        <div class="cols">
            <div><label for="perspectiva">Perspectiva</label>
                <select id="perspectiva" name="perspectiva" required>
                    @foreach($perspectivas as $p)<option value="{{ $p->value }}" @selected(old('perspectiva') === $p->value)>{{ $p->etiqueta() }}</option>@endforeach
                </select>@error('perspectiva')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="ind-nombre">Nombre</label><input id="ind-nombre" name="nombre" value="{{ old('nombre') }}" required>@error('nombre')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="ind-meta">Meta</label><input id="ind-meta" name="meta" type="number" step="any" value="{{ old('meta') }}" required>@error('meta')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="ind-actual">Valor actual</label><input id="ind-actual" name="actual" type="number" step="any" value="{{ old('actual', 0) }}" required>@error('actual')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="ind-unidad">Unidad</label><input id="ind-unidad" name="unidad" value="{{ old('unidad') }}" placeholder="%, días, USD"></div>
        </div>
        <p><button class="btn" type="submit">Agregar indicador</button></p>
    </form>
</section>
@endsection
