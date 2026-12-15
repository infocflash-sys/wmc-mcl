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

// Menu del usuario (<details>): se cierra al hacer clic fuera o con la tecla Escape.
document.addEventListener('click', (e) => { document.querySelectorAll('details.usuario-menu[open]').forEach((d) => { if (!d.contains(e.target)) d.removeAttribute('open'); }); });
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') document.querySelectorAll('details.usuario-menu[open]').forEach((d) => d.removeAttribute('open')); });

// Buscador del menu: coincidencia por caracter (sin importar tildes ni mayusculas), orden por relevancia, teclado completo.
// Prioridad: empieza con lo escrito > una palabra empieza con ello > lo contiene > palabras clave > grupo > letras en orden (aproximada).
(function () {
  const caja = document.getElementById('buscador-menu');
  if (!caja) return;
  const entrada = caja.querySelector('input'); const lista = caja.querySelector('.resultados');
  const norm = (s) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  const items = [...caja.querySelectorAll('.datos-buscador li')].map((li) => ({ etiqueta: li.dataset.etiqueta, grupo: li.dataset.grupo, palabras: li.dataset.palabras || '', href: li.querySelector('a').getAttribute('href'), icono: li.querySelector('svg') ? li.querySelector('svg').outerHTML : '' }));
  let activo = -1; let visibles = [];

  function puntaje(it, q) {
    const e = norm(it.etiqueta); const p = norm(it.palabras); const g = norm(it.grupo);
    if (e.startsWith(q)) return 100 - e.length / 100;
    if (e.split(/[^a-z0-9]+/).some((w) => w.startsWith(q))) return 80;
    if (e.includes(q)) return 60;
    if (p.split(' ').some((w) => w.startsWith(q))) return 50;
    if (q.length >= 3 && p.includes(q)) return 45;
    if (q.length >= 3 && g.includes(q)) return 40;
    let i = 0; for (const c of e) { if (c === q[i]) i++; if (i === q.length) return 20; }
    return 0;
  }
  // Marca en el texto original los caracteres que coinciden (substring si lo hay; si no, letras sueltas en orden).
  function resaltar(texto, q) {
    const n = [...texto].map((c) => (norm(c)[0] || c)).join('');
    const marcados = new Set(); const ix = n.indexOf(q);
    if (ix >= 0) { for (let k = 0; k < q.length; k++) marcados.add(ix + k); }
    else { let i = 0; for (let k = 0; k < n.length && i < q.length; k++) if (n[k] === q[i]) { marcados.add(k); i++; } }
    const frag = document.createDocumentFragment(); let buf = ''; let enMarca = false;
    const volcar = () => { if (!buf) return; if (enMarca) { const m = document.createElement('mark'); m.textContent = buf; frag.appendChild(m); } else frag.appendChild(document.createTextNode(buf)); buf = ''; };
    [...texto].forEach((c, k) => { const m = marcados.has(k); if (m !== enMarca) { volcar(); enMarca = m; } buf += c; });
    volcar();
    return frag;
  }
  function pintar() {
    const q = norm(entrada.value.trim());
    lista.replaceChildren(); activo = -1;
    if (!q) { cerrar(); return; }
    visibles = items.map((it) => ({ it, s: puntaje(it, q) })).filter((x) => x.s > 0).sort((a, b) => b.s - a.s).slice(0, 8).map((x) => x.it);
    if (!visibles.length) {
      const v = document.createElement('li'); v.className = 'vacio-r'; v.textContent = 'Sin coincidencias para «' + entrada.value.trim() + '».'; lista.appendChild(v);
    }
    visibles.forEach((it, k) => {
      const li = document.createElement('li'); li.id = 'res-menu-' + k; li.setAttribute('role', 'option');
      const a = document.createElement('a'); a.href = it.href;
      const ic = document.createElement('span'); ic.innerHTML = it.icono; ic.style.display = 'grid';
      const t = document.createElement('span'); t.appendChild(resaltar(it.etiqueta, q));
      const g = document.createElement('span'); g.className = 'grupo-r'; g.textContent = it.grupo;
      a.append(ic, t, g); li.appendChild(a); lista.appendChild(li);
    });
    lista.hidden = false; entrada.setAttribute('aria-expanded', 'true');
  }
  function cerrar() { lista.hidden = true; entrada.setAttribute('aria-expanded', 'false'); entrada.removeAttribute('aria-activedescendant'); activo = -1; }
  function mover(d) {
    const filas = [...lista.querySelectorAll('li[role=option]')]; if (!filas.length) return;
    activo = (activo + d + filas.length) % filas.length;
    filas.forEach((f, k) => f.classList.toggle('activo', k === activo));
    entrada.setAttribute('aria-activedescendant', filas[activo].id); filas[activo].scrollIntoView({ block: 'nearest' });
  }
  entrada.addEventListener('input', pintar);
  entrada.addEventListener('focus', () => { if (entrada.value.trim()) pintar(); });
  entrada.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); if (lista.hidden) pintar(); mover(1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); mover(-1); }
    else if (e.key === 'Enter') { const a = activo >= 0 ? lista.querySelectorAll('li[role=option] a')[activo] : lista.querySelector('li[role=option] a'); if (a) { e.preventDefault(); window.location.href = a.href; } }
    else if (e.key === 'Escape') { if (entrada.value) { entrada.value = ''; lista.replaceChildren(); } cerrar(); entrada.blur(); }
  });
  document.addEventListener('click', (e) => { if (!caja.contains(e.target)) cerrar(); });
  // Atajo: la tecla / o Ctrl+K llevan al buscador (si no se esta escribiendo en otro campo).
  document.addEventListener('keydown', (e) => {
    const escribiendo = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName) || document.activeElement.isContentEditable;
    if ((e.key === '/' && !escribiendo) || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) { e.preventDefault(); entrada.focus(); entrada.select(); }
  });
})();
