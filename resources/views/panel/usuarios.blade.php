@extends('layouts.koinonia')

@section('titulo', 'Usuarios')
@section('icono', 'users')
@section('tipo', 'listado-ui')
@section('descripcion', 'Personas, líderes y participantes que forman parte de Koinonía.')

@section('encabezado')
Usuarios
@endsection

@section('contenido')

    

    <nav class="ui-herramientas"><a class="ui-primario" href="/usuarios/crear">+ Crear usuario</a></nav>
    <p id="mensaje" role="status">Cargando usuarios...</p>

    <div class="ui-listado-busqueda"><svg class="icono" aria-hidden="true"><use href="#i-search"/></svg><label class="solo-lectores" for="ui-buscar-listado">Filtrar el listado cargado</label><input id="ui-buscar-listado" data-ui-buscar type="search" placeholder="Buscar en este listado…" autocomplete="off" aria-describedby="ui-estado-listado"></div><p class="ui-listado-contador" id="ui-estado-listado" role="status" aria-live="polite"></p>
<div class="tabla-ui">
<table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Rol</th>
                <th>Casas de pertenencia</th>
                <th>Estado</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody id="filas"></tbody>
    </table>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/panel-usuarios.js') }}" defer></script>
@endpush
