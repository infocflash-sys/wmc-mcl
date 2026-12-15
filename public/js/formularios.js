/*
 * WMS MCL · formularios y ventanas de motivo (JavaScript sin librerias).
 * Todo funciona sin esto salvo las ventanas de motivo: sin JS, el boton envia el formulario directo y el
 * servidor igualmente exige el motivo cuando corresponde.
 */

// Ventanas de motivo: un boton con data-dialogo="id" abre el <dialog> de ese id; uno con data-cerrar lo cierra.
document.addEventListener('click', (e) => {
  const abrir = e.target.closest('[data-dialogo]');
  if (abrir) {
    const ventana = document.getElementById(abrir.dataset.dialogo);
    if (ventana && ventana.showModal) {
      e.preventDefault();
      ventana.showModal();
      const campo = ventana.querySelector('textarea,input[type=text]');   // lleva el cursor al motivo
      if (campo) campo.focus();
    }
    return;
  }
  const cerrar = e.target.closest('[data-cerrar]');
  if (cerrar) { e.preventDefault(); cerrar.closest('dialog').close(); }
});

// Cerrar la ventana al hacer clic fuera de ella.
document.querySelectorAll('dialog').forEach((ventana) => ventana.addEventListener('click', (e) => { if (e.target === ventana) ventana.close(); }));

// Evita el doble envio de formularios: un doble clic no debe despachar ni crear dos veces.
document.querySelectorAll('form').forEach((formulario) => formulario.addEventListener('submit', () => {
  formulario.querySelectorAll('button[type=submit]').forEach((boton) => { setTimeout(() => { boton.disabled = true; }, 0); });
}));

// Filtros de los listados: al cambiar un selector se aplica solo.
document.querySelectorAll('form.filtros select').forEach((selector) => selector.addEventListener('change', () => selector.form.submit()));
