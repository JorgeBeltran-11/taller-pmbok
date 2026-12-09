@extends('layouts.app')
@section('titulo', $proyecto ? 'Editar proyecto' : 'Nuevo proyecto')
@section('contenido')
<h1>{{ $proyecto ? 'Editar proyecto' : 'Nuevo proyecto' }}</h1>
<form class="tarjeta" method="POST" action="{{ $proyecto ? route('proyectos.actualizar', $proyecto->id) : route('proyectos.guardar') }}" novalidate>
    @csrf
    @if($proyecto) @method('PUT') @endif
    <div class="cols">
        <div>
            <label for="codigo">Código</label>
            <input id="codigo" name="codigo" value="{{ old('codigo', $proyecto?->codigo) }}" required>
            @error('codigo')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="nombre">Nombre</label>
            <input id="nombre" name="nombre" value="{{ old('nombre', $proyecto?->nombre) }}" required>
            @error('nombre')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>
    <label for="descripcion">Descripción</label>
    <textarea id="descripcion" name="descripcion" rows="3">{{ old('descripcion', $proyecto?->descripcion) }}</textarea>
    @error('descripcion')<p class="error">{{ $message }}</p>@enderror
    <div class="cols">
        <div>
            <label for="gerente_id">Administrador del proyecto</label>
            <select id="gerente_id" name="gerente_id" required>
                <option value="">— Elige —</option>
                @foreach($gerentes as $g)
                    <option value="{{ $g->id }}" @selected(old('gerente_id', $proyecto?->gerente_id) === $g->id)>{{ $g->name }}</option>
                @endforeach
            </select>
            @error('gerente_id')<p class="error">{{ $message }}</p>@enderror
        </div>
        @if($proyecto)
        <div>
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                @foreach($estados as $e)
                    <option value="{{ $e->value }}" @selected(old('estado', $proyecto->estado->value) === $e->value)>{{ $e->etiqueta() }}</option>
                @endforeach
            </select>
        </div>
        @endif
    </div>
    <div class="cols">
        <div>
            <label for="fecha_inicio">Fecha de inicio</label>
            <input id="fecha_inicio" name="fecha_inicio" type="date" value="{{ old('fecha_inicio', $proyecto?->fecha_inicio) }}">
            @error('fecha_inicio')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="fecha_fin">Fecha de fin</label>
            <input id="fecha_fin" name="fecha_fin" type="date" value="{{ old('fecha_fin', $proyecto?->fecha_fin) }}">
            @error('fecha_fin')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="presupuesto">Presupuesto (USD)</label>
            <input id="presupuesto" name="presupuesto" type="number" step="0.01" min="0" value="{{ old('presupuesto', $proyecto?->presupuesto) }}" required>
            @error('presupuesto')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="costo_real">Costo real (USD)</label>
            <input id="costo_real" name="costo_real" type="number" step="0.01" min="0" value="{{ old('costo_real', $proyecto?->costo_real ?? 0) }}">
            @error('costo_real')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="cols">
        <div>
            <label for="avance_planificado">Avance planificado a hoy (%)</label>
            <input id="avance_planificado" name="avance_planificado" type="number" step="0.1" min="0" max="100" value="{{ old('avance_planificado', $proyecto?->avance_planificado ?? 0) }}">
            @error('avance_planificado')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="avance_real">Avance real a hoy (%)</label>
            <input id="avance_real" name="avance_real" type="number" step="0.1" min="0" max="100" value="{{ old('avance_real', $proyecto?->avance_real ?? 0) }}">
            @error('avance_real')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>
    <p class="acciones" style="margin-top:1rem"><button class="btn" type="submit">Guardar</button><a class="btn btn--sec" href="{{ route('proyectos.index') }}">Cancelar</a></p>
</form>
@endsection
