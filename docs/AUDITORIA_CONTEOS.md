# Auditoría de conteos: plataforma de referencia vs WMS_MCL

Generada el 2026-12-18 con `node wms/migracion/auditoria_conteos.mjs` (solo lee el cache local `wms/datos` y la base local: **0 lecturas a Firestore**). Detalle completo en Excel: `mcl/auditoria_conteos_2026-12-18.xlsx`.
**Alcance:** compara contra la *foto del 14/12/2026* (el cache). La producción cambia: la comparación contra su estado actual solo se puede hacer con el refresco pagado (hoy pausado).

## 1. Resultado en una línea
- **Copia íntegra (réplica):** de las 173 colecciones, **157 coinciden exactamente** documento por documento con su tabla de réplica (392.422 filas), **0 difieren** y **0 quedaron sin cargar**; 16 están excluidas a propósito.
- **Carga funcional (tablas propias):** 21 tablas cuadran exacto, 14 cuadran con diferencias totalmente explicadas por pendientes de la conciliación, **1 sin explicar** (ver §4) y 3 sin cuadre 1:1 por diseño (§5).

## 2. Excluidas a propósito (16)
- `_api_keys`: (ni se descargó)
- `hp_acciones`: (no se carga)
- `hp_aparatos`: (no se carga)
- `hp_config`: (no se carga)
- `hp_empleado_tarifa`: (ni se descargó)
- `hp_empleados`: (ni se descargó)
- `hp_fichajes`: (no se carga)
- `hp_intentos`: (no se carga)
- `hp_liquidacion_montos`: (ni se descargó)
- `hp_liquidaciones`: (ni se descargó)
- `hp_log`: (no se carga)
- `hp_pallet_valor`: (no se carga)
- `hp_pallets`: (no se carga)
- `hp_pendientes`: (no se carga)
- `hp_productividad_semanas`: (no se carga)
- `hp_quincenas`: (no se carga)

Motivo: datos salariales/de personal y secretos (decisión del usuario). `hp_*` se descargó solo en parte y no se carga a la base de producción propia.

## 3. Colecciones que cambiaron mientras se descargaban (cache ≠ total informado por Firestore)
| Colección | Docs en Firestore al descargar | Docs en el cache |
|---|---:|---:|
| _deletion_log | 5.635 | 5.645 |
| _sheet_sync_alerts | 21.897 | 21.443 |
| _sheet_sync_requests | 76 | 77 |
| _sheet_sync_runs | 7.604 | 7.642 |
| _transport_sheet_alerts | 437 | 438 |
| _transport_sheet_runs | 511 | 512 |
| airfreight_physical_pieces | 259.975 | 260.011 |
| av_awb_logs | 35.743 | 36.015 |
| inv_af_guias | 2.524 | 2.526 |

Son diferencias de la foto (producción seguía recibiendo datos mientras se bajaba, y hay subcolecciones aplanadas), no pérdidas de la carga. Se corrigen con el refresco.

## 4. Carga funcional: diferencias y su explicación
| Tabla propia | Copia | Esperado | Cargadas | Explicación | Resultado |
|---|---:|---:|---:|---|---|
| aereo_vuelos | 746 | 743 | 743 | -4 vuelo_duplicado_fusionado; +1 vuelo ficticio "sin vuelo" (placeholder:sin-vuelo) para bookings sin vuelo | Cuadra con diferencias explicadas |
| aereo_bultos | 260.011 | 253.109 | 253.109 | -6868 bulto_sin_recepcion; -34 numero_de_pieza_repetido | Cuadra con diferencias explicadas |
| aereo_recepciones | 2.675 | 2.625 | 2.625 | -50 recepcion_sin_booking | Cuadra con diferencias explicadas |
| aereo_holds | 172 | 93 | 93 | -79 hold_sin_guia | Cuadra con diferencias explicadas |
| aereo_manifiestos | 42 | 37 | 37 | -5 manifiesto_sin_guia | Cuadra con diferencias explicadas |
| aereo_splits | 36 | 31 | 31 | -5 split_sin_manifiesto | Cuadra con diferencias explicadas |
| aereo_split_escaneos | 2.328 | 1.754 | 1.754 | -574 escaneo_sin_split | Cuadra con diferencias explicadas |
| aereo_uld_devoluciones | 162 | 185 | 185 | +23 devoluciones creadas desde los documentos de devolución (origen "doc:…", 23 en uld_return_documentos) | Cuadra con diferencias explicadas |
| aereo_ulds | 3.708 | 3.686 | 3.686 | -22 uld_sin_vuelo_o_tipo | Cuadra con diferencias explicadas |
| aereo_ordenes_entrega | 1.147 | 1.135 | 1.135 | -12 do_numero_repetido_o_vacio | Cuadra con diferencias explicadas |
| aereo_entregas_seguimiento | 1.836 | 1.096 | 1.096 | -731 seguimiento_sin_do; -9 seguimiento_repetido | Cuadra con diferencias explicadas |
| alm_recibos | 509 | 497 | 497 | -12 wr_numero_repetido_o_vacio | Cuadra con diferencias explicadas |
| alm_despachos | 103 | 84 | 84 | -19 booking_repetido_o_vacio | Cuadra con diferencias explicadas |
| alm_servicio_entregas | 34 | 22 | 22 | -12 entrega_sin_orden_numero_o_repetida | Cuadra con diferencias explicadas |
| alm_servicio_inspecciones | 23 | 18 | 19 | -5 inspeccion_sin_orden | SIN EXPLICAR (+1) |

Exactas (sin diferencia): `aereo_bookings`, `aereo_retiros`, `aereo_liquidaciones`, `aereo_cargos`, `aereo_k9_dias`, `aereo_k9_facturas`, `trp_facturas`, `trp_proveedores`, `trp_cola_choferes`, `trp_tarifas`, `trp_llegadas`, `alm_liquidaciones`, `alm_cargos`, `alm_documentos`, `alm_servicio_ordenes`, `alm_servicio_liquidaciones`, `alm_servicio_cargos`, `avi_vuelos`, `avi_liquidaciones`, `avi_pallet_tags`, `avi_guias`.

**Sin explicar:** `alm_servicio_inspecciones`. En `alm_servicio_inspecciones` hay 5 incidentes "inspección sin orden" pero solo 4 filas quedaron sin cargar: una se cargó sin orden asociada. Pendiente de revisar la regla de esa etapa; no implica pérdida de datos (la copia íntegra tiene las 23).

## 5. Sin cuadre 1:1 por diseño
- **clients / airfreight_clients / warehouse_service_clients / av_billing_clients** → `clientes`: Los 5 maestros de clientes de la referencia se unifican en una sola tabla (hallazgo H6): 14 clientes únicos.
- **av_awb_screenings (1.976)** → `aereo_screenings`: El screening propio es uno por booking (637); los 1.976 registros por AWB se conservan íntegros en screening_awb_screenings.
- **av_delivery_orders (679)** → `aereo_ordenes_entrega`: Órdenes de entrega de Avianca: se conservan íntegras en av_entrega_ordenes; todavía sin tabla funcional propia (pendiente de confirmar con el usuario).

## 6. Cómo leer los "pendientes"
Cada pendiente es un dato de la referencia que no encajó limpio (por ejemplo, un bulto cuya recepción no existe). **Nunca se pierde**: la fila queda en la copia íntegra (tablas de réplica) y el incidente en `conciliacion_pendientes` (9503 incidentes distintos). El detalle por motivo está en la hoja "Pendientes" del Excel. Los huérfanos de producción (por ejemplo 6.868 bultos sin recepción) son datos que la propia plataforma de referencia ya tenía incoherentes.

## 7. Cómo repetirla
`node wms/migracion/auditoria_conteos.mjs && C:\xampp\php\php.exe wms/migracion/json_a_xlsx.php && node wms/migracion/auditoria_a_md.mjs` (desde la raíz de Barry). Después del refresco de Firestore, se vuelve a correr y se compara con esta acta.
