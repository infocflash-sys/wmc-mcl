/*
 * WMS MCL · menu del usuario conectado (arriba a la derecha).
 * Es un <details>: se abre y cierra solo, sin JavaScript. Este archivo solo agrega cerrarlo al hacer clic afuera o con Escape.
 */
document.addEventListener('click', (e) => {
  document.querySelectorAll('details.usuario-menu[open]').forEach((menu) => { if (!menu.contains(e.target)) menu.removeAttribute('open'); });
});
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') document.querySelectorAll('details.usuario-menu[open]').forEach((menu) => menu.removeAttribute('open'));
});
