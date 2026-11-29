@extends('layouts.koinonia')

@section('titulo', 'Registrar reunión')
@section('icono', 'calendar')
@section('tipo', 'listado-ui')
@section('descripcion', 'Prepara un encuentro y registra la asistencia de tu Casa.')

@section('encabezado')
Registrar reunión y asistencia
@endsection

@section('contenido')
<p><a href="/panel">Volver al panel</a></p>

        

        @if ($errors->any())
            <div class="error" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            class="selector-casa"
            method="GET"
            action="/reuniones/crear"
        >
            <label for="casa">Casa Iglesia *</label>

            <select id="casa" name="id_casa" required>
                <option value="">Selecciona una Casa</option>

                @foreach ($casas as $opcion)
                    <option
                        value="{{ $opcion->id_casa }}"
                        @selected(
                            ($casa->id_casa ?? null)
                            == $opcion->id_casa
                        )
                    >
                        {{ $opcion->nombre_casa }}
                    </option>
                @endforeach
            </select>

            <button type="submit">Cargar integrantes</button>
        </form>

        @if ($casa)
            <h2>{{ $casa->nombre_casa }}</h2>

            @if (! $lider)
                <p>Esta Casa necesita un líder responsable activo.</p>
                <a href="/casas/{{ $casa->id_casa }}/editar">
                    Asignar líder
                </a>
            @else
                <p>Líder responsable: {{ $lider->nombre }}</p>

                <form
                    id="formulario-reunion"
                    method="POST"
                    action="/reuniones"
                >
                    @csrf

                    <input
                        type="hidden"
                        name="id_casa"
                        value="{{ $casa->id_casa }}"
                    >

                    <input
                        type="hidden"
                        name="id_lider"
                        value="{{ $lider->id_usuario }}"
                    >

                    <div class="campo">
                        <label for="fecha">Fecha *</label>
                        <input
                            id="fecha"
                            name="fecha"
                            type="date"
                            value="{{ \App\Support\CamposFormulario::texto('fecha') }}"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label for="tema">Título de la reunión *</label>
                        <input
                            id="tema"
                            name="tema"
                            type="text"
                            value="{{ \App\Support\CamposFormulario::texto('tema') }}"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label for="descripcion">
                            Descripción de la reunión
                        </label>

                        <p id="ayuda-descripcion" class="ayuda">
                            Cuenta brevemente qué se compartió, cómo estuvo
                            el grupo y cualquier punto a recordar.
                        </p>

                        <textarea
                            id="descripcion"
                            name="descripcion"
                            maxlength="3000"
                            aria-describedby="ayuda-descripcion"
                        >{{ \App\Support\CamposFormulario::texto('descripcion') }}</textarea>
                    </div>

                    <h3>Asistencia</h3>

                    <p class="ayuda">
                        Marca a cada integrante de la Casa como presente
                        o ausente. Si alguien faltó, anota el motivo de su
                        ausencia. Quien quede sin marcar permanece
                        pendiente. Solo los presentes se cuentan como
                        asistentes.
                    </p>

                    @forelse ($participantes as $participante)
                        @php
                            $indice = $loop->index;

                            $estado = old(
                                "asistencia.$indice.estado",
                                'pendiente'
                            );
                        @endphp

                        <fieldset class="persona">
                            <legend>{{ $participante->nombre }}</legend>

                            <input
                                type="hidden"
                                name="asistencia[{{ $indice }}][usuario_id]"
                                value="{{ $participante->id_usuario }}"
                            >

                            <div class="campo">
                                <label for="estado-{{ $indice }}">
                                    Asistencia *
                                </label>

                                <select
                                    id="estado-{{ $indice }}"
                                    data-estado-asistencia="motivo-{{ $indice }}"
                                    name="asistencia[{{ $indice }}][estado]"
                                    required
                                >
                                    <option
                                        value="pendiente"
                                        @selected($estado === 'pendiente')
                                    >
                                        Pendiente
                                    </option>

                                    <option
                                        value="presente"
                                        @selected($estado === 'presente')
                                    >
                                        Presente
                                    </option>

                                    <option
                                        value="ausente"
                                        @selected($estado === 'ausente')
                                    >
                                        Ausente
                                    </option>
                                </select>
                            </div>

                            <div
                                id="motivo-{{ $indice }}"
                                @if ($estado !== 'ausente') hidden @endif
                            >
                                <label for="justificacion-{{ $indice }}">
                                    Motivo de ausencia
                                </label>

                                <textarea
                                    id="justificacion-{{ $indice }}"
                                    name="asistencia[{{ $indice }}][justificacion]"
                                    maxlength="1000"
                                    placeholder="Por ejemplo: enfermedad, viaje, trabajo…"
                                >{{ \App\Support\CamposFormulario::texto("asistencia.$indice.justificacion") }}</textarea>
                            </div>
                        </fieldset>
                    @empty
                        <p>
                            Esta Casa no tiene integrantes activos.
                            La reunión se guardará sin registros de asistencia.
                        </p>
                    @endforelse

                    <p class="ayuda">* Campos obligatorios.</p>

                    <div class="acciones">
                        <button type="submit">
                            Guardar reunión y asistencia
                        </button>

                        <a href="/panel">Cancelar</a>
                    </div>
                </form>

                <div
                    id="resultado"
                    role="status"
                    aria-live="polite"
                    tabindex="-1"
                ></div>
            @endif
        @endif
@endsection

@push('scripts')
<script src="{{ asset('js/reuniones-crear.js') }}" defer></script>
@endpush
