@extends('layouts.koinonia')

@section('titulo', 'Categorías de materiales')
@section('icono', 'layers')
@section('tipo', 'listado-ui')
@section('descripcion', 'Organiza los materiales de estudio. Las categorías se guardan en la base SQL.')

@section('encabezado')
Categorías de materiales
@endsection

@section('contenido')
    <nav>
        <a href="/materiales">← Volver a materiales</a>
    </nav>

    @if (session('exito'))
        <p class="exito" role="status">{{ session('exito') }}</p>
    @endif

    @if (session('error'))
        <p class="error" role="alert">{{ session('error') }}</p>
    @endif

    @if ($errors->any())
        <ul class="error" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="/materiales/categorias" class="tarjeta seccion">
        @csrf
        <fieldset>
            <legend>Nueva categoría</legend>

            <label for="nombre-nueva">Nombre</label>
            <input id="nombre-nueva" name="nombre" type="text" minlength="2" maxlength="100"
                value="{{ old('nombre') }}" required>

            <label for="descripcion-nueva">Descripción (opcional)</label>
            <textarea id="descripcion-nueva" name="descripcion" maxlength="500">{{ old('descripcion') }}</textarea>

            <button type="submit">Crear categoría</button>
        </fieldset>
    </form>

    @forelse ($categorias as $categoria)
        <article class="tarjeta seccion">
            <h2>{{ $categoria->nombre }}</h2>
            <p>
                {{ $categoria->materiales_asociados }}
                {{ $categoria->materiales_asociados === 1 ? 'material asociado' : 'materiales asociados' }}
            </p>

            <form method="POST" action="/materiales/categorias/{{ $categoria->id }}">
                @csrf
                @method('PATCH')

                <label for="nombre-{{ $categoria->id }}">Nombre</label>
                <input id="nombre-{{ $categoria->id }}" name="nombre" type="text" minlength="2" maxlength="100"
                    value="{{ $categoria->nombre }}" required>

                <label for="descripcion-{{ $categoria->id }}">Descripción</label>
                <textarea id="descripcion-{{ $categoria->id }}" name="descripcion" maxlength="500">{{ $categoria->descripcion }}</textarea>

                <button type="submit">Guardar cambios</button>
            </form>

            @if ($categoria->materiales_asociados > 0)
                <p class="ayuda">Para eliminarla, primero cambia la categoría de sus materiales.</p>
            @else
                <form data-ui-peligro
                    method="POST"
                    action="/materiales/categorias/{{ $categoria->id }}"
                    data-confirmar="¿Quieres eliminar la categoría «{{ $categoria->nombre }}»?"
                >
                    @csrf
                    @method('DELETE')
                    <button type="submit">Eliminar categoría</button>
                </form>
            @endif
        </article>
    @empty
        <p>Todavía no hay categorías. Crea la primera con el formulario.</p>
    @endforelse
@endsection
