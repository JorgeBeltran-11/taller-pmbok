@extends('layouts.app')
@section('titulo', 'Solicitudes')
@section('contenido')
<h1>Solicitudes de cambio de fase</h1>
<p class="sub">Los administradores piden pasar a la fase siguiente; el Superadmin las aprueba o rechaza.</p>

<section class="tarjeta">
    <h2>Pendientes</h2>
    @forelse($pendientes as $s)
        <div class="acciones" style="margin-bottom:.75rem">
            <span><strong>{{ $s->proyecto_codigo }}</strong>: {{ $s->fase_origen->etiqueta() }} → {{ $s->fase_destino->etiqueta() }} · pedido por {{ $s->solicitante_nombre }}</span>
            <form method="POST" action="{{ route('solicitudes.aprobar', $s->id) }}" class="acciones">
                @csrf
                <input name="comentario" aria-label="Comentario de la aprobación" placeholder="Comentario (opcional)" style="width:14rem">
                <button class="btn btn--chico" type="submit">Aprobar</button>
            </form>
            <form method="POST" action="{{ route('solicitudes.rechazar', $s->id) }}" class="acciones">
                @csrf
                <input name="comentario" aria-label="Motivo del rechazo" placeholder="Motivo (opcional)" style="width:14rem">
                <button class="btn btn--peligro btn--chico" type="submit">Rechazar</button>
            </form>
        </div>
    @empty
        <p class="vacio">No hay solicitudes pendientes.</p>
    @endforelse
</section>

<section class="tarjeta">
    <h2>Resueltas recientemente</h2>
    @forelse($resueltas as $s)
        <p><strong>{{ $s->proyecto_codigo }}</strong>: {{ $s->fase_origen->etiqueta() }} → {{ $s->fase_destino->etiqueta() }} ·
            <span class="insignia {{ $s->estado->value === 'aprobada' ? 'insignia--verde' : 'insignia--rojo' }}">{{ $s->estado->etiqueta() }}</span>
            @if($s->resuelto_por) · por {{ $s->resuelto_por }} @endif
            @if($s->resuelto_en) el {{ \Illuminate\Support\Carbon::parse($s->resuelto_en)->timezone(config('app.timezone'))->format('d/m/Y H:i') }} @endif
            @if($s->comentario) · «{{ $s->comentario }}» @endif</p>
    @empty
        <p class="vacio">Todavía no hay solicitudes resueltas.</p>
    @endforelse
</section>
@endsection
