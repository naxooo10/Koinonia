(() => {
    'use strict';
    const boton = document.querySelector('#alternar-menu, [data-ui-menu]');
    if (!boton) return;

    const movil = window.matchMedia('(max-width: 850px)');
    const clave = 'koinonia.menu.escritorio';
    function mostrar(compacto) {
        document.body.classList.toggle('menu-compacto', compacto);
        boton.setAttribute('aria-expanded', String(!compacto));
        boton.setAttribute('aria-label', compacto ? 'Expandir menú' : 'Contraer menú');
    }
    function restaurar() {
        let compacto = movil.matches;
        if (!compacto) {
            try { compacto = localStorage.getItem(clave) === 'compacto'; } catch {}
        }
        mostrar(compacto);
    }
    restaurar();
    movil.addEventListener('change', restaurar);
    window.addEventListener('pageshow', evento => {
        if (evento.persisted) restaurar();
    });
    boton.addEventListener('click', () => {
        const compacto = !document.body.classList.contains('menu-compacto');
        mostrar(compacto);
        if (!movil.matches) {
            try { localStorage.setItem(clave, compacto ? 'compacto' : 'abierto'); } catch {}
        }
    });
})();
