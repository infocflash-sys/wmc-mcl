/*
 * WMS MCL · NAVEGACION (JavaScript sin librerias): boton "Volver" (pantalla anterior) y boton para ocultar/mostrar el menu lateral,
 * que da mas amplitud de vista. La eleccion del menu se recuerda entre pantallas (localStorage). Sin JS el menu queda visible y
 * "Volver" es un enlace normal a la pantalla anterior.
 */
(function () {
  const app = document.querySelector('.app');
  const CLAVE = 'wms.menu.oculto';
  if (app && localStorage.getItem(CLAVE) === '1') app.classList.add('menu-oculto');

  // Ocultar / mostrar el menu lateral.
  const boton = document.getElementById('alternar-menu');
  if (boton && app) {
    boton.addEventListener('click', () => {
      const oculto = app.classList.toggle('menu-oculto');
      localStorage.setItem(CLAVE, oculto ? '1' : '0');
    });
  }

  // Volver: usa el historial del navegador si hay a donde volver; si no, el enlace (pantalla anterior o el panel).
  document.querySelectorAll('[data-volver]').forEach((a) => a.addEventListener('click', (e) => {
    if (history.length > 1) { e.preventDefault(); history.back(); }
  }));
})();
