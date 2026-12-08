@extends('layouts.app')
@section('titulo', 'Ingresar')
@section('contenido')
<section class="login tarjeta">
    <h1>Ingresar</h1>
    <p class="sub">Accede al gestor de proyectos de software.</p>
    <form method="POST" action="{{ url('/ingresar') }}" novalidate>
        @csrf
        <label for="email">Correo electrónico</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        @error('password')<p class="error">{{ $message }}</p>@enderror
        <p><label style="font-weight:400"><input type="checkbox" name="recordar" value="1" style="width:auto"> Recordarme</label></p>
        <button class="btn" type="submit">Ingresar</button>
    </form>
    <p class="demo">Usuarios de demostración (tras ejecutar el seeder): <code>superadmin@pmbok.test</code> y <code>gerente@pmbok.test</code>, contraseña <code>Pmbok2026!</code></p>
</section>
@endsection
