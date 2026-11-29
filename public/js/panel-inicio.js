(() => {
    'use strict';
    const buscar = document.getElementById('buscar-panel');
    const estadoBusqueda = document.getElementById('estado-busqueda');
    const normalizar = texto => texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

    buscar.addEventListener('input', () => {
        const texto = normalizar(buscar.value.trim());
        let visibles = 0;
        for (const elemento of document.querySelectorAll('[data-busqueda]')) {
            const coincide = normalizar(elemento.dataset.busqueda).includes(texto);
            elemento.hidden = !coincide;
            if (coincide) visibles++;
        }
        estadoBusqueda.textContent = texto ? (visibles ? `${visibles} coincidencia(s) en este panel.` : 'No hay coincidencias en este panel. Prueba otro nombre.') : '';
    });

    const ayuda = document.getElementById('ayuda-panel');
    document.getElementById('abrir-ayuda').addEventListener('click', () => ayuda.showModal());

    document.addEventListener('keydown', evento => {
        if ((evento.ctrlKey || evento.metaKey) && evento.key.toLowerCase() === 'k') {
            evento.preventDefault();
            buscar.focus();
        }
    });

    document.addEventListener('click', evento => {
        const perfil = document.querySelector('.perfil');
        if (!perfil.contains(evento.target)) perfil.open = false;
    });
})();
