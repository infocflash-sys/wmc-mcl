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
| 1 | Sin cobranza aérea (`paid_at` vacío 659/659) | Cobros por liquidación; cobrada cuando lo cobrado cubre el total menos notas de crédito; anular un cobro reabre | `ServicioLiquidacionAerea::cobrar`, `aereo_cobros` | Hecho (`LiquidacionAereaTest`) |
| 2 | Almacén con dos fuentes de verdad (cargos pendientes vs facturas) | Un solo pipeline cargo → liquidación (`alm_cargos` → liquidación de almacén) | módulo Almacén | Hecho (`AlmacenTarifarioTest`) |
| 5 | Cargos duplicados (17 grupos) | Restricción de unicidad de cargo y un cargo no entra en dos liquidaciones (`liquidacion_id`) | `aereo_cargos`, `ServicioLiquidacionAerea::generar` | Hecho |
| 7 | Facturas anuladas sin reemplazo (12, USD 29.735) | Anular exige motivo y destino de los cargos; la nueva liquidación queda como reemplazo (`reemplaza_a_id`); el tablero lista las anuladas sin reemplazo | `ServicioLiquidacionAerea::anular`, `PendientesLiquidarController` | Hecho |
| 9 | 743 ULD abiertas en vuelos despachados | Una ULD abierta con carga impide cerrar el vuelo | `Vuelo::cerrar` | Hecho (`DefectosReferenciaTest`) |
| 10 | Holds abandonados (137/172, mediana 221 días) | Tablero con semáforo en plazo (≤3 d) / vencido / abandonado (>14 d); plazos propios, la referencia no tiene SLA | `HoldsSinResolverController` | Hecho |
| 11 | Fecha de factura retroactiva (658/659) | Fecha de emisión inmutable (trigger) y fecha comercial aparte | `aereo_liquidaciones.emitida_en` | Hecho |
| 12 | Auditoría inconsistente (dos formatos de `change_log`) | Log único append-only (`auditoria_movimientos`); los 2.214 cambios históricos de bookings se absorbieron con fecha y autor originales | `ConciliaHistorialReferencia` | Hecho (también 36.015 eventos de AWB de Avianca y 5.645 borrados de la referencia, sin correos ni contenido; pendiente solo `awb_lines[].audit_log`, que vive dentro de las guías) |
| 14 | Datos de prueba y fechas centinela | Clientes de prueba marcados (`es_prueba`, 6) y excluidos de tableros; regla `FechaPlausible` (2000–2100) | `clientes.es_prueba`, `FechaPlausible` | Hecho (aplicada a la liquidación; falta extenderla a otros formularios) |
| 15 | 628 cargos viejos sin facturar | Tablero de pendientes por cliente y vuelo con antigüedad (≤30 / 31–90 / >90 días) | `PendientesLiquidarController` | Hecho |
| 16 | Integraciones frágiles sin reintento | Cola única: reintentos con espera ×3, pasa a resolución manual al agotarse, cierre con motivo | `ServicioColaIntegraciones`, `integracion_cola` | Hecho (falta conectar cada integración real: llegan con Integraciones) |
| 17 | Libras/pulgadas convertidas sin traza | El bulto guarda valor original y unidad además del valor convertido a kg/cm | `Medidas`, `aereo_bultos.*_original` | Hecho en bultos aéreos (almacén: pendiente) |

## Limitaciones conocidas (no son defectos de la referencia, son del motor)
- MariaDB no dispara triggers con `TRUNCATE`/`DROP`: el usuario de la aplicación en producción NO debe tener esos privilegios.
- El borrado lógico depende de que todo cambio de estado pase por `cambiarEstado()` (la base lo refuerza con triggers de transiciones).

## Conciliación de datos reales (2026-12-16): cómo quedaron los defectos en los datos históricos
- **#8 (integridad referencial):** los 55 bookings sin vuelo cuelgan del vuelo comodín `SIN-VUELO`; 50 recepciones, 6.902 piezas y 79 holds sin enlace quedan solo en la réplica, anotados en `conciliacion_pendientes`.
- **#4 (despacho no propagado):** no se inventa historia: una guía figura despachada solo si su línea lo dice; los casos siguen visibles para decidir.
- **#6 (cobrables absurdos):** 2 guías con cobrable sobre 5 veces el bruto entran sin aprobar y anotadas; cualquier edición posterior exige aprobación.
- **#18 (zona horaria):** las fechas sin zona se toman como hora de Miami y se guardan en UTC; los días sin hora y los cortes irreconocibles quedan anotados.
