<section class="tarjeta" aria-labelledby="t-lb">
    <h2 id="t-lb">Línea base y solicitudes de cambio</h2>
    <p class="sub">La línea base es el presupuesto y la fecha de fin aprobados. Para modificarla, el gerente envía una solicitud y el Superadmin la aprueba o rechaza; al aprobarse, la línea base sube de versión.</p>
    <div class="rejilla" style="margin:0 0 1rem">
        <div class="kpi"><b>v{{ $lineaBase['version'] }}</b><span>Versión de la línea base</span></div>
        <div class="kpi"><b>${{ number_format($lineaBase['presupuesto'], 0, ',', '.') }}</b><span>Presupuesto aprobado</span></div>
        <div class="kpi"><b>{{ $lineaBase['fecha_fin'] ?: '—' }}</b><span>Fecha de fin aprobada</span></div>
    </div>

    <h3>Historial de solicitudes</h3>
    <div class="tabla"><table>
        <thead><tr><th scope="col">Cambio</th><th scope="col">Anterior</th><th scope="col">Propuesto</th><th scope="col">Justificación</th><th scope="col">Solicitante</th><th scope="col">Estado</th>@if(auth()->user()->esSuperadmin())<th scope="col">Resolver</th>@endif</tr></thead>
        <tbody>
        @forelse($cambios as $c)
            <tr>
                <td>{{ $tiposCambio[$c->tipo] ?? $c->tipo }}</td>
                <td>{{ $c->valor_anterior }}</td>
                <td>{{ $c->valor_nuevo }}</td>
                <td>{{ $c->justificacion }}</td>
                <td>{{ $c->solicitante_nombre }}</td>
                <td><span class="insignia {{ $c->estado->value === 'aprobada' ? 'insignia--verde' : ($c->estado->value === 'rechazada' ? 'insignia--rojo' : 'insignia--ambar') }}">{{ $c->estado->etiqueta() }}</span></td>
                @if(auth()->user()->esSuperadmin())
                <td>
                    @if($c->estado->value === 'pendiente')
                    <form method="POST" action="{{ route('cambios.aprobar', $c->id) }}" class="acciones">@csrf<input name="comentario" aria-label="Comentario de la aprobación" placeholder="Comentario" class="w-40"><button class="btn btn--chico" type="submit">Aprobar</button></form>
                    <form method="POST" action="{{ route('cambios.rechazar', $c->id) }}" class="acciones">@csrf<input name="comentario" aria-label="Motivo del rechazo" placeholder="Motivo" class="w-40"><button class="btn btn--peligro btn--chico" type="submit">Rechazar</button></form>
                    @else
                    —
                    @endif
                </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="7" class="vacio">No hay solicitudes de cambio. La línea base vigente es la original.</td></tr>
        @endforelse
        </tbody>
    </table></div>

    @can('gestionar', $proyecto)
    <h3 style="margin-top:1.25rem">Solicitar un cambio</h3>
    <form method="POST" action="{{ route('cambios.guardar', $proyecto->id) }}" novalidate>
        @csrf
        <div class="cols">
            <div>
                <label for="cam-tipo">Qué cambiar</label>
                <select id="cam-tipo" name="tipo" required>
                    @foreach($tiposCambio as $clave => $etiqueta)<option value="{{ $clave }}" @selected(old('tipo') === $clave)>{{ $etiqueta }}</option>@endforeach
                </select>
                @error('tipo')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cam-valor">Valor propuesto</label>
                <input id="cam-valor" name="valor" value="{{ old('valor') }}" required aria-describedby="cam-ayuda">
                <p id="cam-ayuda" class="demo">Presupuesto: número (ej. 56000). Fecha de fin: AAAA-MM-DD.</p>
                @error('valor')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cam-just">Justificación</label>
                <input id="cam-just" name="justificacion" value="{{ old('justificacion') }}" required>
                @error('justificacion')<p class="error">{{ $message }}</p>@enderror
            </div>
        </div>
        <p><button class="btn" type="submit">Enviar solicitud</button></p>
    </form>
    @endcan
</section>
