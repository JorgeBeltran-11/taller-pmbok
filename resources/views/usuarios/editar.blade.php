@extends('layouts.app')
@section('titulo', 'Editar usuario')
@section('contenido')
<h1>Editar usuario</h1>
<p class="sub">{{ $usuario->email }}</p>
<form class="tarjeta" method="POST" action="{{ route('usuarios.actualizar', $usuario->id) }}" novalidate>
    @csrf @method('PUT')
    <div class="cols">
        <div><label for="name">Nombre</label><input id="name" name="name" value="{{ old('name', $usuario->name) }}" required>@error('name')<p class="error">{{ $message }}</p>@enderror</div>
        <div><label for="rol">Rol</label>
            <select id="rol" name="rol" required>
                @foreach($roles as $r)<option value="{{ $r->value }}" @selected(old('rol', $usuario->rol) === $r->value)>{{ $r->etiqueta() }}</option>@endforeach
            </select>@error('rol')<p class="error">{{ $message }}</p>@enderror</div>
        <div><label for="password">Nueva contraseña (opcional)</label><input id="password" name="password" type="password" autocomplete="new-password">@error('password')<p class="error">{{ $message }}</p>@enderror</div>
    </div>
    <p class="acciones" style="margin-top:1rem"><button class="btn" type="submit">Guardar</button><a class="btn btn--sec" href="{{ route('usuarios.index') }}">Cancelar</a></p>
</form>
@endsection
