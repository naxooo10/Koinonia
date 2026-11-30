@extends('layouts.koinonia')

@section('titulo', 'Gestionar material')
@section('icono', 'folder')
@section('tipo', 'formulario-ui')
@section('descripcion', 'Comparte recursos que acompañen el crecimiento de la comunidad.')

@section('encabezado')
{{ $material ? 'Editar material' : 'Subir material' }}
@endsection

@section('contenido')
<a href="/materiales">← Volver a materiales</a>

    

    @if ($errors->any())
        <ul class="error" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form
        method="POST"
        enctype="multipart/form-data"
        action="{{ $material ? '/materiales/'.$material->id_material : '/materiales' }}"
    >
        @csrf

        @if ($material)
            @method('PATCH')
        @endif

        <div class="campo">
            <label for="titulo">Título</label>

            <input
                id="titulo"
                name="titulo"
                type="text"
                maxlength="150"
                value="{{ \App\Support\CamposFormulario::texto('titulo', $material->titulo ?? '') }}"
                required
            >
        </div>

        @php
            $categoriaElegida = (string) old(
                'id_categoria',
                $material->id_categoria ?? ($material->id_categoria_sugerida ?? '')
            );
        @endphp

        <div class="campo">
            <label for="id_categoria">Categoría</label>

            <select
                id="id_categoria"
                name="id_categoria"
                aria-describedby="ayuda-categoria"
                @required(! $categoriaAntigua)
            >
                <option value="">
                    {{ $categoriaAntigua ? 'Conservar la categoría anterior: '.$categoriaAntigua : 'Selecciona una categoría' }}
                </option>

                @foreach ($categorias as $categoria)
                    <option
                        value="{{ $categoria->id }}"
                        @selected($categoriaElegida === (string) $categoria->id)
                    >
                        {{ $categoria->nombre }}
                    </option>
                @endforeach
            </select>

            <p class="ayuda" id="ayuda-categoria">
                @if ($categorias->isEmpty())
                    Todavía no hay categorías.
                @endif
                <a href="/materiales/categorias">Gestionar categorías</a>
            </p>

            @if ($categoriaAntigua)
                <p class="ayuda">
                    Este material tiene la categoría escrita como texto («{{ $categoriaAntigua }}»).
                    Si eliges una categoría de la lista, quedará enlazada a ella.
                </p>
            @endif
        </div>

        <div class="campo">
            <label for="archivo">
                {{ $material ? 'Reemplazar archivo' : 'Archivo' }}
            </label>

            <input
                id="archivo"
                name="archivo"
                type="file"
                accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.mp3"
                aria-describedby="ayuda-archivo"
                @required(! $material)
            >

            <p class="ayuda" id="ayuda-archivo">
                Formatos: PDF, Word, PowerPoint, Excel, TXT o audio MP3.
                Tamaño máximo permitido por la aplicación: 150 MB.
            </p>

            @if ($material)
                <p class="ayuda">
                    Si no seleccionas un archivo, se conservará el actual.
                </p>
            @endif
        </div>

        <button type="submit">
            {{ $material ? 'Guardar cambios' : 'Subir material' }}
        </button>
    </form>
@endsection
