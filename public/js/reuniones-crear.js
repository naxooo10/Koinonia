(() => {
    'use strict';
    const formulario = document.getElementById('formulario-reunion');

    // El motivo de ausencia solo se muestra para quien queda ausente.
    for (const selector of document.querySelectorAll('[data-estado-asistencia]')) {
        const bloque = document.getElementById(selector.dataset.estadoAsistencia);

        const actualizar = () => {
            if (bloque) bloque.hidden = selector.value !== 'ausente';
        };

        selector.addEventListener('change', actualizar);
        actualizar();
    }

    if (formulario) {
        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();

            const resultado = document.getElementById('resultado');
            const boton = formulario.querySelector(
                'button[type="submit"]'
            );

            resultado.replaceChildren();
            resultado.className = '';
            resultado.textContent = 'Guardando reunión...';

            boton.disabled = true;
            boton.textContent = 'Guardando...';
            formulario.setAttribute('aria-busy', 'true');

            try {
                const respuesta = await fetch(formulario.action, {
                    method: 'POST',
                    body: new FormData(formulario),
                    headers: {
                        Accept: 'application/json'
                    }
                });

                const tipoContenido = respuesta.headers.get(
                    'content-type'
                ) ?? '';

                if (!tipoContenido.includes('application/json')) {
                    throw new Error(
                        'El servidor no devolvió una respuesta válida. ' +
                        'Recarga la página antes de intentarlo nuevamente.'
                    );
                }

                const datos = await respuesta.json();

                if (!respuesta.ok) {
                    const errores = Object.values(
                        datos.errors ?? {}
                    ).flat();

                    throw new Error(
                        errores.join(' ') ||
                        datos.message ||
                        'No se pudo guardar la reunión.'
                    );
                }

                resultado.className = 'exito';

                const mensaje = document.createElement('p');
                mensaje.textContent =
                    `Reunión #${datos.id_reunion} guardada.`;

                const resumen = document.createElement('p');
                resumen.textContent =
                    `Presentes: ${datos.asistentes_registrados}. ` +
                    `Ausentes: ${datos.ausentes}. ` +
                    `Pendientes: ${datos.pendientes}.`;

                const enlace = document.createElement('a');
                enlace.href = '/reuniones/crear';
                enlace.textContent = 'Registrar otra reunión';

                resultado.append(mensaje, resumen, enlace);
                formulario.hidden = true;
            } catch (error) {
                resultado.className = 'error';
                resultado.textContent = error.message;
            } finally {
                boton.disabled = false;
                boton.textContent = 'Guardar reunión y asistencia';
                formulario.removeAttribute('aria-busy');
                resultado.focus();
            }
        });
    }
})();
