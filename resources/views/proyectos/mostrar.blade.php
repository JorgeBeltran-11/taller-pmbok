@extends('layouts.app')
@section('titulo', $proyecto->codigo)
@section('contenido')
<div class="cabecera">
    <div>
        <h1>{{ $proyecto->codigo }} · {{ $proyecto->nombre }}</h1>
        <p class="sub">Gerente: {{ $gerente?->name ?? '—' }} · Estado: {{ $proyecto->estado->etiqueta() }}</p>
    </div>
    <div class="acciones">
        <a class="btn" href="{{ route('planificacion.mostrar', $proyecto->id) }}">Tablero, cronograma y RACI</a>
        @if(auth()->user()->esSuperadmin())
        <a class="btn btn--sec" href="{{ route('proyectos.editar', $proyecto->id) }}">Editar</a>
        <form method="POST" action="{{ route('proyectos.eliminar', $proyecto->id) }}" onsubmit="return confirm('¿Eliminar este proyecto?')">@csrf @method('DELETE')<button class="btn btn--peligro" type="submit">Eliminar</button></form>
        @endif
    </div>
</div>

@if($proyecto->estaArchivado())
<p class="aviso aviso--error" role="status"><strong>Proyecto archivado.</strong> Está cerrado y solo se puede consultar; el Superadmin puede reabrirlo cambiando su estado.</p>
@endif

<section class="tarjeta" aria-labelledby="t-fases">
    <h2 id="t-fases">Fase del ciclo de vida</h2>
    <ol class="fases">
        @foreach(\App\Enums\Fase::cases() as $f)
            <li class="{{ $f === $proyecto->fase ? 'actual' : ($f->orden() < $proyecto->fase->orden() ? 'hecha' : '') }}" @if($f === $proyecto->fase) aria-current="step" @endif>{{ $f->etiqueta() }}</li>
        @endforeach
    </ol>
    @if(auth()->user()->esSuperadmin())
    <div class="acciones">
        @if($proyecto->fase->anterior() !== null)
        <form method="POST" action="{{ route('proyectos.retroceder', $proyecto->id) }}" class="acciones">
            @csrf
            <label class="salto" for="justificacion-retroceso">Justificación del retroceso</label>
            <input id="justificacion-retroceso" name="comentario" required minlength="3" maxlength="300" placeholder="Justificación del retroceso (obligatoria)" style="width:16rem">
            <button class="btn btn--sec" type="submit">← Fase anterior</button>
        </form>
        @endif
        <form method="POST" action="{{ route('proyectos.avanzar', $proyecto->id) }}">@csrf<button class="btn" type="submit">Avanzar de fase →</button></form>
    </div>
    @elseif($solicitudPendiente)
    <p class="aviso aviso--ok" role="status">Hay una solicitud pendiente para pasar a <strong>{{ $solicitudPendiente->fase_destino->etiqueta() }}</strong>. El Superadmin debe aprobarla.</p>
    @else
    <form method="POST" action="{{ route('proyectos.solicitar', $proyecto->id) }}">@csrf<button class="btn" type="submit">Solicitar paso a la siguiente fase</button></form>
    <p class="sub" style="margin-top:.5rem">Para solicitar el cambio, primero completa los entregables de la fase actual.</p>
    @endif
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

<section class="tarjeta" aria-labelledby="t-evm">
    <h2 id="t-evm">Valor ganado (EVM)</h2>
    <p class="sub">Compara lo planificado, lo logrado y lo gastado. Un índice mayor o igual a 1 es saludable.</p>
    <div class="rejilla" style="margin:0">
        <div class="kpi"><b>${{ number_format($evm['pv'], 0, ',', '.') }}</b><span>Valor planificado (PV) · avance plan {{ $proyecto->avance_planificado }} %</span></div>
        <div class="kpi"><b>${{ number_format($evm['ev'], 0, ',', '.') }}</b><span>Valor ganado (EV) · avance real {{ $proyecto->avance_real }} %</span></div>
        <div class="kpi"><b>${{ number_format($evm['ac'], 0, ',', '.') }}</b><span>Costo real (AC)</span></div>
        <div class="kpi"><b><span class="insignia insignia--{{ $evm['semaforo_costo'] }}">{{ $evm['cpi'] ?? '—' }}<span class="sr-only"> (semáforo {{ $evm['semaforo_costo'] }})</span></span></b><span>Índice de costo (CPI = EV/AC)</span></div>
        <div class="kpi"><b><span class="insignia insignia--{{ $evm['semaforo_plazo'] }}">{{ $evm['spi'] ?? '—' }}<span class="sr-only"> (semáforo {{ $evm['semaforo_plazo'] }})</span></span></b><span>Índice de plazo (SPI = EV/PV)</span></div>
        <div class="kpi"><b>{{ $evm['eac'] !== null ? '$'.number_format($evm['eac'], 0, ',', '.') : '—' }}</b><span>Costo estimado al terminar (EAC)</span></div>
    </div>
</section>

<section class="tarjeta" aria-labelledby="t-ent">
    <h2 id="t-ent">Entregables por fase</h2>
    <p class="sub">Marca cada entregable al completarlo. Para pasar de fase deben estar completos los de la fase actual.</p>
    @foreach($fases as $f)
        @php($lista = array_values(array_filter($proyecto->entregables ?? [], fn ($e) => $e['fase'] === $f->value)))
        <h3>{{ $f->etiqueta() }} @if($f === $proyecto->fase)<span class="insignia">fase actual</span>@endif</h3>
        @forelse($lista as $e)
            <form method="POST" action="{{ route('entregables.alternar', [$proyecto->id, $e['id']]) }}" class="acciones" style="margin-bottom:.35rem">
                @csrf
                <span class="insignia {{ $e['completado'] ? 'insignia--verde' : 'insignia--ambar' }}">{{ $e['completado'] ? 'Completo' : 'Pendiente' }}</span>
                <span>{{ $e['nombre'] }}</span>
                <button class="btn btn--sec btn--chico" type="submit">{{ $e['completado'] ? 'Reabrir' : 'Marcar completo' }}</button>
            </form>
        @empty
            <p class="vacio" style="text-align:left;padding:.25rem 0">Sin entregables en esta fase.</p>
        @endforelse
    @endforeach
    <h3 style="margin-top:1rem">Agregar entregable</h3>
    <form method="POST" action="{{ route('entregables.guardar', $proyecto->id) }}" novalidate>
        @csrf
        <div class="cols">
            <div><label for="ent-fase">Fase</label>
                <select id="ent-fase" name="fase" required>@foreach($fases as $f)<option value="{{ $f->value }}" @selected(old('fase', $proyecto->fase->value) === $f->value)>{{ $f->etiqueta() }}</option>@endforeach</select>
                @error('fase')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="ent-nombre">Nombre</label><input id="ent-nombre" name="nombre" value="{{ old('nombre') }}" required>@error('nombre')<p class="error">{{ $message }}</p>@enderror</div>
        </div>
        <p><button class="btn" type="submit">Agregar entregable</button></p>
    </form>
</section>

@include('proyectos._cambios')

<section class="tarjeta" aria-labelledby="t-rie">
    <h2 id="t-rie">Registro de riesgos</h2>
    <p class="sub">Puntaje = probabilidad × impacto (1 a 5). Alto desde 15, medio desde 8.</p>
    <div class="tabla"><table>
        <thead><tr><th scope="col">Riesgo</th><th scope="col">Prob.</th><th scope="col">Imp.</th><th scope="col">Nivel</th><th scope="col">Respuesta</th><th scope="col">Responsable</th><th scope="col">Estado</th><th scope="col"><span class="salto">Acciones</span></th></tr></thead>
        <tbody>
        @forelse($riesgos as $r)
            <tr>
                <td>{{ $r['descripcion'] }}</td>
                <td>{{ $r['probabilidad'] }}</td>
                <td>{{ $r['impacto'] }}</td>
                <td><span class="insignia insignia--{{ $r['nivel'] === 'alto' ? 'rojo' : ($r['nivel'] === 'medio' ? 'ambar' : 'verde') }}">{{ ucfirst($r['nivel']) }} ({{ $r['puntaje'] }})</span></td>
                <td>{{ $r['respuesta'] ?: '—' }}</td>
                <td>{{ $r['responsable'] ?: '—' }}</td>
                <td>{{ $r['estado'] === 'abierto' ? 'Abierto' : 'Cerrado' }}</td>
                <td class="acciones">
                    <form method="POST" action="{{ route('riesgos.alternar', [$proyecto->id, $r['id']]) }}">@csrf<button class="btn btn--sec btn--chico" type="submit">{{ $r['estado'] === 'abierto' ? 'Cerrar' : 'Reabrir' }}</button></form>
                    <form method="POST" action="{{ route('riesgos.eliminar', [$proyecto->id, $r['id']]) }}" onsubmit="return confirm('¿Eliminar este riesgo?')">@csrf @method('DELETE')<button class="btn btn--peligro btn--chico" type="submit">Quitar</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="vacio">Aún no hay riesgos registrados. Agrega el primero abajo.</td></tr>
        @endforelse
        </tbody>
    </table></div>

    <h3 style="margin-top:1.25rem">Registrar riesgo</h3>
    <form method="POST" action="{{ route('riesgos.guardar', $proyecto->id) }}" novalidate>
        @csrf
        <div class="cols">
            <div><label for="rie-desc">Descripción</label><input id="rie-desc" name="descripcion" value="{{ old('descripcion') }}" required>@error('descripcion')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="rie-prob">Probabilidad (1-5)</label><input id="rie-prob" name="probabilidad" type="number" min="1" max="5" value="{{ old('probabilidad') }}" required>@error('probabilidad')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="rie-imp">Impacto (1-5)</label><input id="rie-imp" name="impacto" type="number" min="1" max="5" value="{{ old('impacto') }}" required>@error('impacto')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="rie-resp">Respuesta planificada</label><input id="rie-resp" name="respuesta" value="{{ old('respuesta') }}"></div>
            <div><label for="rie-resp2">Responsable</label><input id="rie-resp2" name="responsable" value="{{ old('responsable') }}"></div>
        </div>
        <p><button class="btn" type="submit">Registrar riesgo</button></p>
    </form>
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
                <td><span class="insignia insignia--{{ $i['semaforo'] }}">{{ $i['cumplimiento'] }} %<span class="sr-only"> (semáforo {{ $i['semaforo'] }})</span></span></td>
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
