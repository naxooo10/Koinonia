@extends('layouts.koinonia')

@section('titulo', 'Informe de reuniones')
@section('icono', 'chart')
@section('tipo', 'listado-ui')
@section('descripcion', 'Una mirada a los encuentros y la asistencia de nuestras Casas.')

@section('encabezado')
Informe de reuniones
@endsection

@section('contenido')
<nav aria-label="Navegación principal">
            <a href="/panel">Panel principal</a>
            <a href="/panel/casas">Casas</a>
            <a href="/panel/usuarios">Usuarios</a>
        </nav>

        

        <p>
            Selecciona el mes y el año.
            Los demás filtros son opcionales.
        </p>

        <form id="filtros">
            <div>
                <label for="mes">Mes *</label>
                <select id="mes" name="mes" required>
                    @foreach ([
                        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo',
                        4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
                        7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre',
                        10 => 'Octubre', 11 => 'Noviembre',
                        12 => 'Diciembre'
                    ] as $numero => $nombre)
                        <option
                            value="{{ $numero }}"
                            @selected(
                                $numero === (int) now()->format('n')
                            )
                        >
                            {{ $nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="anio">Año *</label>
                <input
                    id="anio"
                    name="anio"
                    type="number"
                    min="2000"
                    max="2100"
                    value="{{ now()->year }}"
                    required
                >
            </div>

            <div>
                <label for="id_lider">Líder</label>
                <select id="id_lider" name="id_lider" disabled>
                    <option value="">Todos</option>
                </select>
            </div>

            <div>
                <label for="id_casa">Casa Iglesia</label>
                <select id="id_casa" name="id_casa" disabled>
                    <option value="">Todas</option>
                </select>
            </div>

            <div>
                <label for="id_participante">Integrante</label>
                <select
                    id="id_participante"
                    name="id_participante"
                    aria-describedby="ayuda-integrante"
                    disabled
                >
                    <option value="">Todos</option>
                </select>
                <p id="ayuda-integrante" class="ayuda">
                    Busca a la persona registrada, sin importar
                    su rol o estado de asistencia.
                </p>
            </div>

            <div>
                <label for="cantidad_asistentes">
                    Cantidad de presentes
                </label>
                <input
                    id="cantidad_asistentes"
                    name="cantidad_asistentes"
                    type="number"
                    min="0"
                    placeholder="Cualquier cantidad"
                    aria-describedby="ayuda-cantidad"
                >
                <p id="ayuda-cantidad" class="ayuda">
                    Busca una cantidad exacta. No incluye
                    ausentes ni pendientes.
                </p>
            </div>

            <div class="acciones">
                <button type="submit">Consultar reuniones</button>
            </div>
        </form>

        <p id="estado-filtros" class="ayuda" role="status">
            Cargando opciones de filtros...
        </p>

        <p id="mensaje" role="status" aria-live="polite">
            Selecciona los filtros y presiona «Consultar reuniones».
        </p>

        <section
            id="resultados"
            aria-label="Reuniones encontradas"
            aria-busy="false"
        ></section>
@endsection

@push('scripts')
<script src="{{ asset('js/panel-reuniones.js') }}" defer></script>
@endpush
