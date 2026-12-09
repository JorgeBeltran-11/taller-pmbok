<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Gestor de proyectos') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<a class="salto" href="#contenido">Saltar al contenido</a>
<header class="barra">
    <div class="barra__in">
        <a class="marca" href="{{ route('panel') }}">{{ config('app.name') }}</a>
        @auth
        <nav aria-label="Principal">
            <ul>
                <li><a href="{{ route('panel') }}" @if(request()->routeIs('panel')) aria-current="page" @endif>Panel</a></li>
                <li><a href="{{ route('proyectos.index') }}" @if(request()->routeIs('proyectos.*')) aria-current="page" @endif>Proyectos</a></li>
                <li><a href="{{ route('cmi') }}" @if(request()->routeIs('cmi')) aria-current="page" @endif>Cuadro de mando</a></li>
                @if(auth()->user()->esSuperadmin())
                <li><a href="{{ route('solicitudes.index') }}" @if(request()->routeIs('solicitudes.*')) aria-current="page" @endif>Solicitudes</a></li>
                <li><a href="{{ route('usuarios.index') }}" @if(request()->routeIs('usuarios.*')) aria-current="page" @endif>Usuarios</a></li>
                <li><a href="{{ route('auditoria') }}" @if(request()->routeIs('auditoria')) aria-current="page" @endif>Auditoría</a></li>
                @endif
            </ul>
        </nav>
        <div class="usuario">
            <span>{{ auth()->user()->name }} · {{ auth()->user()->etiquetaRol() }}</span>
            <form method="POST" action="{{ route('salir') }}">@csrf<button class="btn btn--sec btn--chico" type="submit">Salir</button></form>
        </div>
        @endauth
    </div>
</header>
<main id="contenido" tabindex="-1">
    @if(session('exito'))<p class="aviso aviso--ok" role="status">{{ session('exito') }}</p>@endif
    @if(session('error'))<p class="aviso aviso--error" role="alert">{{ session('error') }}</p>@endif
    @if($errors->any())
    <div class="aviso aviso--error" role="alert" aria-labelledby="resumen-errores">
        <p id="resumen-errores"><strong>Hay {{ $errors->count() }} {{ $errors->count() === 1 ? 'error' : 'errores' }} en el formulario:</strong></p>
        <ul>@foreach($errors->all() as $mensaje)<li>{{ $mensaje }}</li>@endforeach</ul>
    </div>
    @endif
    @yield('contenido')
</main>
<footer class="pie">Gestor de proyectos de software · PMBOK 7 · <a href="{{ route('estado') }}">Estado del sistema</a></footer>
@stack('scripts')
</body>
</html>
