# Prueba de carga — 2026-12-16 (primera pasada, solo lectura)

**Herramienta:** `tests/Carga/carga.mjs` (usuarios virtuales que navegan por las pantallas reales; solo GET). Clave por variable de entorno, nunca en archivos.
**Datos:** base local completa (253 mil bultos, 3.531 guías, 1.149 bookings, 746 vuelos, etc.). **Equipo:** laptop de 4 núcleos, que además corre el generador de carga y la base; no es el host.

| Corrida | Usuarios | Resultado |
|---|---|---|
| Servidor de desarrollo (disco compartido con Windows) | 500 (1 pedido cada ~1,25 s) | **0 errores** en 3.340 pedidos; p50 12,9 s, p95 17,3 s; tope 32 pedidos/s |
| Servidor desde el disco del contenedor + OPcache + caché de configuración | 60 | **0 errores**; p50 227 ms, p95 947 ms; 34 pedidos/s |

## Hallazgos
1. **Sin errores bajo 500 usuarios simultáneos:** ninguna pantalla falló ni se cayó la base. (La carga fue más dura que la real: 500 usuarios pidiendo cada ~1,25 s ≈ 400 pedidos/s ofrecidos; una persona real espera 10–30 s.)
2. **Un error real hallado y corregido:** la ficha del booking daba 500 en los bookings sin screening (texto mal armado en la vista). Ya tiene prueba de regresión.
3. **El tiempo lo domina el entorno, no el código:** cada pantalla cuesta 15–27 ms de código y 5–11 ms de base; el disco compartido con Windows la volvía de 3,7 s. Sin eso y con cachés, 50–95 ms.
4. **Capacidad en este equipo (4 núcleos compartidos):** ~34 pedidos/s; el procesador es el límite. Con tiempo de pensar realista (10–30 s) equivale a unos 300–1.000 usuarios activos; a validar en el host.
5. **Pantalla más pesada: el inicio** (183 ms, casi todo en base). Candidata a optimizar (contadores con caché).

## Para el host (producción)
PHP-FPM o equivalente (no `artisan serve`), OPcache activo, `php artisan optimize` en cada despliegue, sesiones y caché fuera de la base si el tráfico crece, y repetir esta prueba (también con escrituras: escaneos, altas) sobre una copia de la base.
