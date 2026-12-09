@extends('layouts.app')
@section('titulo', 'Usuarios')
@section('contenido')
<h1>Usuarios</h1>
<p class="sub">Gestiona quién puede entrar al sistema y con qué rol.</p>
<div class="tabla">
<table>
    <thead><tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Rol</th><th scope="col">Estado</th><th scope="col"><span class="salto">Acciones</span></th></tr></thead>
    <tbody>
    @foreach($usuarios as $u)
        <tr>
            <th scope="row">{{ $u->name }}</th><td>{{ $u->email }}</td><td>{{ $u->etiquetaRol() }}</td>
            <td><span class="insignia {{ $u->activo ? 'insignia--verde' : 'insignia--rojo' }}">{{ $u->activo ? 'Activo' : 'Inactivo' }}</span></td>
            <td class="acciones">
                <a class="btn btn--sec btn--chico" href="{{ route('usuarios.editar', $u->id) }}">Editar</a>
                <form method="POST" action="{{ route('usuarios.alternar', $u->id) }}">@csrf<button class="btn btn--sec btn--chico" type="submit">{{ $u->activo ? 'Desactivar' : 'Activar' }}</button></form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>

<section class="tarjeta" style="margin-top:1.25rem">
    <h2>Nuevo usuario</h2>
    <form method="POST" action="{{ route('usuarios.guardar') }}" novalidate>
        @csrf
        <div class="cols">
            <div><label for="name">Nombre</label><input id="name" name="name" value="{{ old('name') }}" required>@error('name')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="email">Correo</label><input id="email" name="email" type="email" value="{{ old('email') }}" required>@error('email')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="password">Contraseña</label><input id="password" name="password" type="password" autocomplete="new-password" required>@error('password')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label for="rol">Rol</label>
                <select id="rol" name="rol" required>
                    @foreach($roles as $r)<option value="{{ $r->value }}" @selected(old('rol') === $r->value)>{{ $r->etiqueta() }}</option>@endforeach
                </select>@error('rol')<p class="error">{{ $message }}</p>@enderror</div>
        </div>
        <p><button class="btn" type="submit">Crear usuario</button></p>
    </form>
</section>
@endsection
