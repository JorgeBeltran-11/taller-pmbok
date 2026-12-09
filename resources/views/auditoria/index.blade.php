@extends('layouts.app')
@section('titulo', 'Auditoría')
@section('contenido')
<h1>Auditoría</h1>
<p class="sub">Últimas acciones registradas en el sistema.</p>
<div class="tabla">
<table>
    <thead><tr><th scope="col">Fecha</th><th scope="col">Usuario</th><th scope="col">Acción</th><th scope="col">Entidad</th><th scope="col">Detalle</th></tr></thead>
    <tbody>
    @forelse($registros as $r)
        <tr>
            <td>{{ $r->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
            <td>{{ $r->usuario_nombre }}</td><td>{{ $r->accion }}</td><td>{{ $r->entidad }}</td><td>{{ $r->detalle }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="vacio">Aún no hay registros.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
