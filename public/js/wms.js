/*
 * WMS MCL - comportamiento minimo del front (JavaScript sin librerias).
 * Todo funciona sin esto salvo las ventanas de motivo: sin JS, el boton envia el formulario directo y el
 * servidor igualmente exige el motivo cuando corresponde.
 */
document.addEventListener('click', (e) => {
  // Boton que abre una ventana de confirmacion con motivo: <button data-dialogo="id">
  const abrir = e.target.closest('[data-dialogo]');
  if (abrir) {
    const d = document.getElementById(abrir.dataset.dialogo);
    if (d && d.showModal) { e.preventDefault(); d.showModal(); const c = d.querySelector('textarea,input[type=text]'); if (c) c.focus(); }
    return;
  }
  // Boton que cierra su ventana: <button data-cerrar>
  const cerrar = e.target.closest('[data-cerrar]');
  if (cerrar) { e.preventDefault(); cerrar.closest('dialog').close(); }
});

// Cerrar la ventana al hacer clic fuera de ella.
document.querySelectorAll('dialog').forEach((d) => d.addEventListener('click', (e) => { if (e.target === d) d.close(); }));

// Evita doble envio de formularios (un doble clic no debe despachar dos veces).
document.querySelectorAll('form').forEach((f) => f.addEventListener('submit', () => {
  f.querySelectorAll('button[type=submit]').forEach((b) => { setTimeout(() => { b.disabled = true; }, 0); });
}));

// Filtros: al cambiar un selector se aplica solo.
document.querySelectorAll('form.filtros select').forEach((s) => s.addEventListener('change', () => s.form.submit()));
