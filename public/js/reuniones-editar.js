(() => {
    'use strict';
    // El motivo de ausencia solo se muestra para quien queda ausente.
    for (const selector of document.querySelectorAll('[data-estado-asistencia]')) {
        const bloque = document.getElementById(selector.dataset.estadoAsistencia);

        const actualizar = () => {
            if (bloque) bloque.hidden = selector.value !== 'ausente';
        };

        selector.addEventListener('change', actualizar);
        actualizar();
    }
})();
