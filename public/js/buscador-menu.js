/*
 * WMS MCL · buscador del menu (centro del encabezado).
 * Busca por coincidencia de caracteres, sin importar tildes ni mayusculas, entre las opciones que el usuario SI puede ver
 * (la lista la arma el servidor en .datos-buscador, ya filtrada por permisos). Teclado completo: flechas, Enter, Escape y
 * el atajo "/" o Ctrl+K para ir al buscador.
 * Prioridad de los resultados: empieza con lo escrito > una palabra empieza con ello > lo contiene > palabras clave >
 * grupo > letras sueltas en orden (busqueda aproximada).
 */
(function () {
  const caja = document.getElementById('buscador-menu');
  if (!caja) return;   // paginas sin menu (acceso)

  const entrada = caja.querySelector('input');
  const lista = caja.querySelector('.resultados');
  let activo = -1;   // fila resaltada con el teclado

  // Opciones disponibles, leidas de la lista oculta que dejo el servidor.
  const items = [...caja.querySelectorAll('.datos-buscador li')].map((li) => ({
    etiqueta: li.dataset.etiqueta,
    grupo: li.dataset.grupo,
    palabras: li.dataset.palabras || '',
    href: li.querySelector('a').getAttribute('href'),
    icono: li.querySelector('svg') ? li.querySelector('svg').outerHTML : '',
  }));

  /** Minusculas y sin tildes, para comparar "Parámetros" con "param". */
  const norm = (texto) => texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

  /** Puntaje de una opcion para lo escrito (0 = no coincide). Mayor puntaje = mas arriba. */
  function puntaje(opcion, q) {
    const etiqueta = norm(opcion.etiqueta);
    const palabras = norm(opcion.palabras);
    const grupo = norm(opcion.grupo);
    if (etiqueta.startsWith(q)) return 100 - etiqueta.length / 100;
    if (etiqueta.split(/[^a-z0-9]+/).some((p) => p.startsWith(q))) return 80;
    if (etiqueta.includes(q)) return 60;
    if (palabras.split(' ').some((p) => p.startsWith(q))) return 50;
    if (q.length >= 3 && palabras.includes(q)) return 45;   // con 1-2 letras las palabras clave y el grupo meten ruido
    if (q.length >= 3 && grupo.includes(q)) return 40;
    let i = 0;
    for (const letra of etiqueta) { if (letra === q[i]) i++; if (i === q.length) return 20; }   // letras en orden
    return 0;
  }

  /** Devuelve el texto original con <mark> sobre los caracteres que coinciden (el trozo exacto, o letras sueltas en orden). */
  function resaltar(texto, q) {
    const plano = [...texto].map((c) => (norm(c)[0] || c)).join('');
    const marcados = new Set();
    const inicio = plano.indexOf(q);
    if (inicio >= 0) { for (let k = 0; k < q.length; k++) marcados.add(inicio + k); }
    else { let i = 0; for (let k = 0; k < plano.length && i < q.length; k++) if (plano[k] === q[i]) { marcados.add(k); i++; } }

    const fragmento = document.createDocumentFragment();
    let tramo = ''; let enMarca = false;
    const volcar = () => {
      if (!tramo) return;
      if (enMarca) { const m = document.createElement('mark'); m.textContent = tramo; fragmento.appendChild(m); }
      else fragmento.appendChild(document.createTextNode(tramo));
      tramo = '';
    };
    [...texto].forEach((c, k) => { const marca = marcados.has(k); if (marca !== enMarca) { volcar(); enMarca = marca; } tramo += c; });
    volcar();
    return fragmento;
  }

  /** Dibuja el desplegable con las 8 mejores coincidencias (o el aviso de que no hay ninguna). */
  function pintar() {
    const q = norm(entrada.value.trim());
    lista.replaceChildren();
    activo = -1;
    if (!q) { cerrar(); return; }

    const visibles = items.map((it) => ({ it, s: puntaje(it, q) })).filter((x) => x.s > 0).sort((a, b) => b.s - a.s).slice(0, 8).map((x) => x.it);
    if (!visibles.length) {
      const vacio = document.createElement('li');
      vacio.className = 'vacio-r';
      vacio.textContent = 'Sin coincidencias para «' + entrada.value.trim() + '».';
      lista.appendChild(vacio);
    }
    visibles.forEach((it, k) => {
      const li = document.createElement('li');
      li.id = 'res-menu-' + k;
      li.setAttribute('role', 'option');
      const enlace = document.createElement('a');
      enlace.href = it.href;
      const icono = document.createElement('span'); icono.innerHTML = it.icono; icono.style.display = 'grid';
      const nombre = document.createElement('span'); nombre.appendChild(resaltar(it.etiqueta, q));
      const grupo = document.createElement('span'); grupo.className = 'grupo-r'; grupo.textContent = it.grupo;
      enlace.append(icono, nombre, grupo);
      li.appendChild(enlace);
      lista.appendChild(li);
    });
    lista.hidden = false;
    entrada.setAttribute('aria-expanded', 'true');
  }

  function cerrar() {
    lista.hidden = true;
    entrada.setAttribute('aria-expanded', 'false');
    entrada.removeAttribute('aria-activedescendant');
    activo = -1;
  }

  /** Mueve la fila resaltada (d = +1 baja, -1 sube), dando la vuelta en los extremos. */
  function mover(d) {
    const filas = [...lista.querySelectorAll('li[role=option]')];
    if (!filas.length) return;
    activo = (activo + d + filas.length) % filas.length;
    filas.forEach((fila, k) => fila.classList.toggle('activo', k === activo));
    entrada.setAttribute('aria-activedescendant', filas[activo].id);
    filas[activo].scrollIntoView({ block: 'nearest' });
  }

  entrada.addEventListener('input', pintar);
  entrada.addEventListener('focus', () => { if (entrada.value.trim()) pintar(); });
  entrada.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); if (lista.hidden) pintar(); mover(1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); mover(-1); }
    else if (e.key === 'Enter') {
      const enlace = activo >= 0 ? lista.querySelectorAll('li[role=option] a')[activo] : lista.querySelector('li[role=option] a');
      if (enlace) { e.preventDefault(); window.location.href = enlace.href; }
    } else if (e.key === 'Escape') {
      if (entrada.value) { entrada.value = ''; lista.replaceChildren(); }
      cerrar();
      entrada.blur();
    }
  });
  document.addEventListener('click', (e) => { if (!caja.contains(e.target)) cerrar(); });

  // Atajo: "/" o Ctrl+K llevan al buscador (salvo que se este escribiendo en otro campo).
  document.addEventListener('keydown', (e) => {
    const escribiendo = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName) || document.activeElement.isContentEditable;
    if ((e.key === '/' && !escribiendo) || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) {
      e.preventDefault();
      entrada.focus();
      entrada.select();
    }
  });
})();
