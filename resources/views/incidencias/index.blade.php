@extends('layouts.koinonia')

@section('titulo', 'Problemas reportados')
@section('icono', 'help')
@section('encabezado', 'Problemas reportados')
@section('descripcion', 'Revisa los avisos que las personas enviaron desde su perfil.')
@section('contenido')
    @forelse ($reportes as $reporte)
        <article class="tarjeta seccion">
            <h2>{{ $nombres->get($reporte->usuario_id) ?? 'Cuenta no disponible' }}</h2>
            <p>{{ $reporte->detalle }}</p>
            @if ($reporte->estado === 'abierta')
                <form action="{{ url('/incidencias/'.$reporte->id.'/resolver') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit">Marcar como resuelto</button>
                </form>
            @else
                <p>Resuelto</p>
            @endif
        </article>
    @empty
        <p>Todavía no se han reportado problemas.</p>
    @endforelse
    @if ($reportes->hasPages())
        <nav class="paginacion" aria-label="Páginas de problemas reportados">
            @if ($reportes->previousPageUrl())
                <a href="{{ $reportes->previousPageUrl() }}">← Anterior</a>
            @endif
            <span>Página {{ $reportes->currentPage() }} de {{ $reportes->lastPage() }}</span>
            @if ($reportes->nextPageUrl())
                <a href="{{ $reportes->nextPageUrl() }}">Siguiente →</a>
            @endif
        </nav>
    @endif
@endsection
