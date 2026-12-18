/*
 * WMS MCL · AVISO DE ESPERA (JavaScript sin librerias). Muestra la rueda con "Actualizando Datos... Espere por Favor" cada vez que la
 * pantalla va a procesar datos: envio de formularios, filtros que se aplican solos y enlaces que cargan otra pantalla.
 * No se muestra en descargas (enlaces /exportar/, data-sin-espera, target=_blank), porque la pagina no cambia y la rueda se quedaria girando.
 * Si el servidor tarda demasiado o el usuario vuelve atras, se oculta sola.
 */
(function () {
  const velo = document.createElement('div');
  velo.className = 'espera';
  velo.setAttribute('role', 'status');
  velo.innerHTML = '<div class="rueda"></div><div class="leyenda">Actualizando Datos... Espere por Favor</div>';
  document.body.appendChild(velo);

  // Muestra el velo; se oculta solo a los 2 minutos por si la respuesta nunca llega.
  function mostrar() { velo.classList.add('activa'); setTimeout(ocultar, 120000); }
  function ocultar() { velo.classList.remove('activa'); }

  // Volver con "atras" restaura la pagina desde memoria: sin esto quedaria el velo puesto.
  window.addEventListener('pageshow', ocultar);

  // Formularios: se muestra al enviar, salvo los marcados o los que descargan un archivo. Se decide tras los demas manejadores (por si cancelan el envio).
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.hasAttribute('data-sin-espera') || f.target === '_blank' || /\/exportar\//.test(f.action)) return;
    setTimeout(() => { if (!e.defaultPrevented) mostrar(); }, 0);
  });

  // Filtros que se aplican solos al cambiar un selector (el envio programatico no dispara "submit").
  document.addEventListener('change', (e) => {
    if (e.target.matches('form.filtros select') && !e.target.form.hasAttribute('data-sin-espera')) mostrar();
  });

  // Enlaces que cambian de pantalla (no descargas, ni anclas, ni ventanas nuevas, ni clic con teclas especiales).
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    const url = a.getAttribute('href');
    if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-sin-espera') || a.hasAttribute('data-dialogo') || /^(#|mailto:|tel:|javascript:)/.test(url) || /\/exportar\//.test(url)) return;
    if (a.origin !== location.origin) return;
    mostrar();
  });
})();
