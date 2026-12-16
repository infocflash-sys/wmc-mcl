/*
 * PRUEBA DE CARGA de WMS MCL: simula N usuarios virtuales (clientes y operadores) navegando a la vez por las pantallas reales,
 * con datos reales cargados. SOLO LECTURA (solo pide pantallas con GET); no crea ni modifica nada.
 *
 * Uso (la clave NO se guarda en ningun archivo, se pasa por variable de entorno):
 *   CARGA_CLAVE=... node tests/Carga/carga.mjs --url http://localhost:8002 --usuarios 500 --subida 20 --duracion 90
 *
 * Todos los usuarios virtuales comparten UNA sesion de administrador (el login publico tiene limite por IP a proposito).
 * Cada usuario repite: elige una pantalla segun su peso, la pide, espera un "tiempo de pensar" de 0,5 a 2 s y sigue.
 * Informa por pantalla: pedidos, errores, p50/p95/p99 y maximo en milisegundos, mas el total y los pedidos por segundo.
 */
import { setTimeout as esperar } from 'node:timers/promises';

const arg = (n, d) => { const i = process.argv.indexOf('--' + n); return i > 0 ? process.argv[i + 1] : d; };
const BASE = arg('url', 'http://localhost:8002');
const USUARIOS = +arg('usuarios', 500);
const SUBIDA = +arg('subida', 20);       // segundos para llegar a todos los usuarios
const DURACION = +arg('duracion', 90);   // segundos totales de la prueba (incluye la subida)
const CLAVE = process.env.CARGA_CLAVE;
const EMAIL = process.env.CARGA_EMAIL || 'admin@wmsmcl.local';
let cookies = {};

/** Guarda las cookies que devuelve el servidor y arma la cabecera Cookie de los pedidos siguientes. */
function guardarCookies(res) {
  for (const c of res.headers.getSetCookie()) { const [kv] = c.split(';'); const i = kv.indexOf('='); cookies[kv.slice(0, i)] = kv.slice(i + 1); }
}
const cabeceraCookie = () => Object.entries(cookies).map(([k, v]) => `${k}=${v}`).join('; ');

/** Pide una ruta con la sesion; devuelve estado, texto y milisegundos. Nunca lanza: un fallo de red es estado 0. */
async function pedir(ruta) {
  const t0 = performance.now();
  try {
    const res = await fetch(BASE + ruta, { headers: { Cookie: cabeceraCookie() }, redirect: 'manual', signal: AbortSignal.timeout(60000) });
    const texto = await res.text();
    return { estado: res.status, texto, ms: performance.now() - t0 };
  } catch (e) { return { estado: 0, texto: '', ms: performance.now() - t0 }; }
}

/** Ingresa por el formulario real (token, token de tiempo anti-robots, honeypot vacio) y deja la sesion en `cookies`. */
async function ingresar() {
  const g = await fetch(BASE + '/login', { redirect: 'manual' });
  guardarCookies(g);
  const html = await g.text();
  const campo = (n) => html.match(new RegExp(`name="${n}" value="([^"]*)"`))?.[1];
  await esperar(4000);                                   // el servidor rechaza envios demasiado rapidos
  const cuerpo = new URLSearchParams({ _token: campo('_token'), _t: campo('_t'), sitio_web: '', email: EMAIL, clave: CLAVE });
  const p = await fetch(BASE + '/login', { method: 'POST', body: cuerpo, redirect: 'manual', headers: { Cookie: cabeceraCookie() } });
  guardarCookies(p);
  if (p.status !== 302 || (p.headers.get('location') || '').includes('/login')) throw new Error('No se pudo ingresar (estado ' + p.status + ')');
}

/** Descubre ids reales de fichas recorriendo los listados, para pedir pantallas de detalle que existen. */
async function descubrir() {
  const ids = {};
  for (const [clave, ruta, patron] of [
    ['vuelo', '/aereo/vuelos', /\/aereo\/vuelos\/(\d+)"/g], ['booking', '/aereo/bookings', /\/aereo\/bookings\/(\d+)"/g], ['guia', '/aereo/guias', /\/aereo\/guias\/(\d+)"/g],
    ['recepcion', '/aereo/recepciones', /\/aereo\/recepciones\/(\d+)"/g], ['hold', '/aereo/holds', /\/aereo\/holds\/(\d+)"/g], ['retiro', '/aereo/retiros', /\/aereo\/retiros\/(\d+)"/g],
    ['manifiesto', '/aereo/manifiestos', /\/aereo\/manifiestos\/(\d+)"/g], ['split', '/aereo/splits', /\/aereo\/splits\/(\d+)"/g], ['pedido', '/aereo/pedidos-retiro', /\/aereo\/pedidos-retiro\/(\d+)"/g],
  ]) { const r = await pedir(ruta); ids[clave] = [...new Set([...r.texto.matchAll(patron)].map((m) => m[1]))]; }
  return ids;
}

/** Escoge un elemento al azar de una lista. */
const uno = (l) => l[Math.floor(Math.random() * l.length)];

/** Catalogo de escenarios con su peso: lo mas habitual (listados y busquedas) pesa mas que lo raro (informes). */
function escenarios(ids) {
  const e = [
    [10, 'inicio', () => '/'], [12, 'listado vuelos', () => '/aereo/vuelos'], [14, 'listado bookings', () => '/aereo/bookings'],
    [16, 'listado guias', () => '/aereo/guias?page=' + (1 + Math.floor(Math.random() * 20))], [8, 'buscar guia por AWB', () => '/aereo/guias?q=' + (13400000000 + Math.floor(Math.random() * 99999999))],
    [10, 'listado recepciones', () => '/aereo/recepciones'], [4, 'listado holds', () => '/aereo/holds'], [4, 'listado retiros', () => '/aereo/retiros'],
    [4, 'listado manifiestos', () => '/aereo/manifiestos'], [3, 'listado splits', () => '/aereo/splits'], [3, 'pedidos de retiro', () => '/aereo/pedidos-retiro'],
    [2, 'auditoria', () => '/administracion/auditoria'],
  ];
  for (const [peso, clave, ruta, nombre] of [[8, 'vuelo', '/aereo/vuelos/', 'ficha vuelo'], [10, 'booking', '/aereo/bookings/', 'ficha booking'], [12, 'guia', '/aereo/guias/', 'ficha guia'],
    [6, 'recepcion', '/aereo/recepciones/', 'ficha recepcion'], [3, 'hold', '/aereo/holds/', 'ficha hold'], [3, 'retiro', '/aereo/retiros/', 'ficha retiro'],
    [3, 'manifiesto', '/aereo/manifiestos/', 'ficha manifiesto'], [3, 'split', '/aereo/splits/', 'ficha split'], [2, 'pedido', '/aereo/pedidos-retiro/', 'ficha pedido'],
    [4, 'booking', '/aereo/bookings/', 'ficha screening']]) {
    if (ids[clave]?.length) e.push([peso, nombre, () => ruta + uno(ids[clave]) + (nombre === 'ficha screening' ? '/screening' : '')]);
  }
  return e;
}

/** Elige un escenario segun su peso. */
function elegir(lista) {
  let r = Math.random() * lista.reduce((a, x) => a + x[0], 0);
  for (const x of lista) { r -= x[0]; if (r <= 0) return x; }
  return lista[0];
}

const muestras = new Map();   // nombre -> { ms: [], errores: 0, estados: {} }
/** Anota el resultado de un pedido: tiempo y, si no fue 200, el estado. */
function anotar(nombre, r) {
  const m = muestras.get(nombre) ?? { ms: [], errores: 0, estados: {} };
  m.ms.push(r.ms); m.estados[r.estado] = (m.estados[r.estado] || 0) + 1;
  if (r.estado !== 200) m.errores++;
  muestras.set(nombre, m);
}
const pct = (a, p) => a.length ? a[Math.min(a.length - 1, Math.floor(a.length * p))] : 0;

/** Un usuario virtual: espera su turno de la subida y repite pedidos hasta el final de la prueba. */
async function usuario(n, lista, fin) {
  await esperar((n / USUARIOS) * SUBIDA * 1000);
  while (Date.now() < fin) {
    const [, nombre, ruta] = elegir(lista);
    anotar(nombre, await pedir(ruta()));
    await esperar(500 + Math.random() * 1500);
  }
}

/** Imprime el informe: una fila por pantalla y el total. */
function informe(seg) {
  const filas = [...muestras.entries()].map(([n, m]) => { const o = [...m.ms].sort((a, b) => a - b); return { n, c: o.length, err: m.errores, p50: pct(o, 0.5), p95: pct(o, 0.95), p99: pct(o, 0.99), max: o.at(-1) ?? 0, est: m.estados }; });
  console.log('\npantalla'.padEnd(24) + 'pedidos  errores   p50    p95    p99     max   estados');
  for (const f of filas.sort((a, b) => b.p95 - a.p95)) console.log(f.n.padEnd(24) + String(f.c).padStart(7) + String(f.err).padStart(9) + [f.p50, f.p95, f.p99, f.max].map((x) => String(Math.round(x)).padStart(7)).join('') + '   ' + JSON.stringify(f.est));
  const todos = filas.flatMap((f) => [...muestras.get(f.n).ms]).sort((a, b) => a - b);
  const errores = filas.reduce((a, f) => a + f.err, 0);
  console.log(`\nTOTAL: ${todos.length} pedidos en ${seg.toFixed(0)} s (${(todos.length / seg).toFixed(1)} por s) · errores ${errores} (${(100 * errores / todos.length).toFixed(2)} %) · p50 ${Math.round(pct(todos, .5))} ms · p95 ${Math.round(pct(todos, .95))} ms · p99 ${Math.round(pct(todos, .99))} ms · max ${Math.round(todos.at(-1))} ms`);
}

if (!CLAVE) { console.error('Falta CARGA_CLAVE'); process.exit(1); }
await ingresar();
const ids = await descubrir();
console.log('Fichas halladas:', Object.fromEntries(Object.entries(ids).map(([k, v]) => [k, v.length])));
const lista = escenarios(ids);
const inicio = Date.now();
await Promise.all(Array.from({ length: USUARIOS }, (_, n) => usuario(n, lista, inicio + DURACION * 1000)));
informe((Date.now() - inicio) / 1000);
