(() => {
    'use strict';
    async function cargarCasas() {
        const mensaje = document.getElementById('mensaje');
        const filas = document.getElementById('filas');

        try {
            const respuesta = await fetch('/casas', {headers: {Accept: 'application/json'}});

            if (!respuesta.ok) {
                throw new Error('No se pudieron cargar las casas.');
            }

            const casas = await respuesta.json();
            filas.replaceChildren();

            for (const casa of casas) {
                const fila = document.createElement('tr');

                for (const valor of [
                    casa.nombre_casa,
                    casa.direccion,
                    casa.estado ? 'Activa' : 'Inactiva'
                ]) {
                    const celda = document.createElement('td');
                    celda.textContent = valor ?? '';
                    fila.appendChild(celda);
                }

                const celdaAccion = document.createElement('td');
                const enlace = document.createElement('a');

                enlace.href = `/casas/${casa.id_casa}/editar`;
                enlace.textContent = 'Editar';

                celdaAccion.appendChild(enlace);
                fila.appendChild(celdaAccion);
                filas.appendChild(fila);
            }

            mensaje.textContent = casas.length
                ? `Casas registradas: ${casas.length}.`
                : 'No hay casas registradas.';
        } catch (error) {
            mensaje.textContent = 'No se pudo cargar la lista. Revisa tu conexión y vuelve a abrir esta página.';
            mensaje.className = 'error';
        }
    }

    cargarCasas();
})();
