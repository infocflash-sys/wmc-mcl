# Registro de defectos de la plataforma de referencia y su corrección

Cada fila: qué estaba mal en la plataforma de referencia (WMS MCL sobre Firebase), cómo se corrige acá, dónde vive la corrección
y qué prueba la protege. Se actualiza al cerrar cada tarea (regla del proyecto). Origen del análisis: `../../wms/CIRCUITO_ESTADOS_Y_REPLICA.md` §4.

Leyenda de estado: **Hecho** = en código con prueba · **Parcial** = base lista, falta una fase · **Pendiente**.

| # | Qué estaba mal (referencia) | Corrección en WMS_MCL | Dónde | Estado |
|---|---|---|---|---|
| 3 | `airfreight_bookings.status` valía siempre `submitted`; el estado real eran 6 banderas sueltas | Máquina de estados explícita; el booking deriva su estado de sus guías | `Booking::sincronizarEstadoPorGuias`, `AereoSeeder` | Hecho |
| 4 | Despachar el vuelo no propagaba a las guías (915 guías sin despachar en vuelos cerrados) | El vuelo no se puede cerrar si hay guías activas sin despachar; el error lista las guías | `Vuelo::cerrar` | Hecho |
| 6 | Pesos cobrables absurdos (276.466 kg cobrables contra 2.885 brutos) | Se rechaza cobrable > 5× bruto salvo aprobación explícita (permiso propio, queda auditado) | `Guia::booted`, `GuiaController::aprobarCobrable` | Hecho |
| 8 | Sin integridad referencial: bultos borrados, bookings sin vuelo (53), recepciones sin guía | Claves foráneas reales, CHECK en la base, bultos se anulan con motivo (nunca se borran) | migración `..._000007`, `Bulto::anular` | Hecho |
| 13 | Banderas mezcladas (dispatched, closed, received…) en el mismo documento | Un estado por entidad + historial inmutable | `estados`, `historial_estados` | Hecho |
| 18 | Zonas horarias mezcladas (horas locales sin zona) | Todo en UTC; cada aeropuerto declara su zona y la pantalla muestra/recibe hora local del aeropuerto | `Vuelo::salidaLocal`, `VueloController` | Hecho |
| — | Cierre forzado de recepción sin motivo ni tablero (6 recepciones con piezas pendientes) | Forzar exige motivo y queda en historial; el tablero lista recepciones forzadas | `Recepcion::forzarCierre`, panel | Hecho |
| — | Se podían crear bookings sobre vuelos cerrados/cancelados | El modelo rechaza bookings en vuelos no operativos | `Booking::booted` | Hecho (tarea 4) |
| — | Se podían agregar guías a bookings cancelados/despachados | El modelo rechaza guías en bookings que no admiten operación | `Guia::booted` | Hecho (tarea 4) |
| — | Cancelar un booking dejaba sus guías activas "huérfanas" | Cancelar un booking cancela en cascada sus guías no despachadas (con motivo) y bloquea si alguna ya se despachó | `Booking::cancelar` | Hecho (tarea 4) |
| — | Se recibían más bultos que las piezas declaradas y se repetían números de pieza entre recepciones | El modelo rechaza exceso de bultos vigentes y números de pieza repetidos dentro de la misma guía | `Bulto::booted` | Hecho (tarea 4) |
| — | AWB sin validación (prefijo de otra aerolínea, dígito verificador erróneo) | Validación de formato, prefijo de la aerolínea del vuelo y dígito verificador IATA (serie mod 7) | `ReglaAwb` | Hecho (tarea 4) |
| 1, 2, 5, 7 | Facturación: cargos duplicables, tarifas sin versión, facturas anuladas sin reemplazo | Diseñado para Fase 2 (cargos únicos por unidad+concepto+versión, notas de crédito) | `docs/PLAN_FASES.md` | Pendiente |
| 9–12, 14–17 | Cobranza aérea inexistente, almacén con dos fuentes de verdad, ULD sin cierre, holds sin SLA, etc. | Fases 2–4 | `docs/PLAN_FASES.md` | Pendiente |

## Limitaciones conocidas (no son defectos de la referencia, son del motor)
- MariaDB no dispara triggers con `TRUNCATE`/`DROP`: el usuario de la aplicación en producción NO debe tener esos privilegios.
- El borrado lógico depende de que todo cambio de estado pase por `cambiarEstado()` (la base lo refuerza con triggers de transiciones).
