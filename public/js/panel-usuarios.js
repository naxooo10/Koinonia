(() => {
    'use strict';
    async function cargarUsuarios() {
        const mensaje = document.getElementById('mensaje');
        const filas = document.getElementById('filas');

        try {
            const respuesta = await fetch('/usuarios', {headers: {Accept: 'application/json'}});

            if (!respuesta.ok) {
                throw new Error('No se pudieron cargar los usuarios.');
            }

            const usuarios = await respuesta.json();
            filas.replaceChildren();

            // Las cuentas por aprobar se muestran primero.
            usuarios.sort((a, b) => Number(b.pendiente) - Number(a.pendiente));
            const pendientes = usuarios.filter((usuario) => usuario.pendiente).length;

            for (const usuario of usuarios) {
                const fila = document.createElement('tr');

                for (const valor of [
                    usuario.nombre,
                    usuario.email,
                    usuario.nombre_rol,
                    usuario.nombre_casa || 'Sin Casa asignada',
                    usuario.estado
                        ? 'Activo'
                        : (usuario.pendiente ? 'Pendiente de aprobación' : 'Inactivo')
                ]) {
                    const celda = document.createElement('td');
                    celda.textContent = valor;
                    fila.appendChild(celda);
                }

                const celdaAccion = document.createElement('td');
                const enlace = document.createElement('a');
                enlace.href = `/usuarios/${usuario.id_usuario}/editar`;
                enlace.textContent = usuario.pendiente ? 'Revisar y aprobar' : 'Editar';

                celdaAccion.appendChild(enlace);
                fila.appendChild(celdaAccion);
                filas.appendChild(fila);
            }

            mensaje.textContent = usuarios.length
                ? `Personas registradas: ${usuarios.length}.`
                    + (pendientes ? ` Por aprobar: ${pendientes}.` : '')
                : 'No hay usuarios registrados.';
        } catch (error) {
            mensaje.textContent = 'No se pudo cargar la lista. Revisa tu conexión y vuelve a abrir esta página.';
            mensaje.className = 'error';
        }
    }

    cargarUsuarios();
})();
