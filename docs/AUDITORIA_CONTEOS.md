# Auditoría de conteos: plataforma de referencia vs WMS_MCL

Generada el 2026-12-22 con `node wms/migracion/auditoria_conteos.mjs` (solo lee el cache local `wms/datos` y la base local: **0 lecturas a Firestore**). Detalle completo en Excel: `mcl/auditoria_conteos_2026-12-22.xlsx`.
**Alcance:** compara contra la *foto del 14/12/2026* (el cache). La producción cambia: la comparación contra su estado actual solo se puede hacer con el refresco pagado (hoy pausado).

## 1. Resultado en una línea
- **Copia íntegra (réplica):** de las 173 colecciones, **157 coinciden exactamente** documento por documento con su tabla de réplica (400.297 filas), **0 difieren** y **0 quedaron sin cargar**; 16 están excluidas a propósito.
- **Carga funcional (tablas propias):** 18 tablas cuadran exacto, 18 cuadran con diferencias totalmente explicadas por pendientes de la conciliación, **0 sin explicar** (ver §4) y 3 sin cuadre 1:1 por diseño (§5).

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
| _deletion_log | 5.635 | 5.659 |
| _metrics_daily | 270 | 274 |
| _sheet_sync_alerts | 21.897 | 18.110 |
| _sheet_sync_flight_audit | 578 | 591 |
| _sheet_sync_requests | 76 | 82 |
| _sheet_sync_runs | 7.604 | 7.894 |
| _transport_sheet_alerts | 437 | 472 |
| _transport_sheet_runs | 511 | 546 |
| air_billing_charges | 5.871 | 6.056 |
| air_billing_rate_cierre | 19 | 23 |
| air_freight_rate_history | 10 | 23 |
| air_freight_rate_overrides | 1 | 2 |
| air_freight_rates | 3 | 4 |
| air_invoices | 659 | 680 |
| airfreight_bookings | 1.148 | 1.169 |
| airfreight_clients | 14 | 15 |
| airfreight_doc_receptions | 2.675 | 2.725 |
| airfreight_flights | 746 | 763 |
| airfreight_manifests | 42 | 48 |
| airfreight_physical_pieces | 259.975 | 264.937 |
| airfreight_split_scans | 2.328 | 2.415 |
| airfreight_splits | 36 | 38 |
| av_awb_logs | 35.743 | 38.543 |
| av_awb_screening_manual | 39 | 58 |
| av_awb_screening_runs | 405 | 461 |
| av_awb_screening_triggers | 178 | 206 |
| av_awb_screenings | 1.976 | 2.155 |
| av_delivery_orders | 679 | 718 |
| av_flight_awbs | 2.024 | 2.184 |
| av_flights | 194 | 201 |
| av_manifest_checks | 2.332 | 2.477 |
| av_pallet_tags | 2.524 | 2.672 |
| av_screening_alerts | 81 | 86 |
| av_screening_emails | 411 | 443 |
| billing_charges | 1.045 | 1.105 |
| buildup_ulds | 3.708 | 3.789 |
| delivery_orders | 1.147 | 1.171 |
| delivery_tracking | 1.836 | 1.897 |
| dispatch_loaded_pieces | 462 | 482 |
| dispatches | 103 | 106 |
| driver_queue | 1.398 | 1.446 |
| inv_af_guias | 2.524 | 3.054 |
| inv_guias | 2.050 | 2.189 |
| inventory_doc_logs | 3.340 | 3.559 |
| inventory_documents | 597 | 625 |
| invoices | 106 | 113 |
| k9_dias | 105 | 112 |
| k9_envios | 51 | 60 |
| kpi_costos_dia | 57 | 64 |
| kpi_guias | 3.533 | 3.585 |
| kpi_hechos_recepcion | 663 | 713 |
| kpi_posiciones | 3.653 | 3.734 |
| pickup_orders | 226 | 229 |
| rate_schedule | 32 | 36 |
| screening_dryrun | 2 | 7 |
| screening_events | 2.256 | 2.463 |
| skid_deliveries | 5 | 7 |
| skid_monthly | 4 | 5 |
| storage_alerts | 109 | 115 |
| tampa_cargo_invoice_lines | 1.130 | 1.435 |
| tampa_cargo_invoices | 4 | 5 |
| tr_facturas | 60 | 63 |
| tr_hechos_entrega | 613 | 669 |
| tr_hechos_recogida | 816 | 866 |
| tr_horarios | 89 | 96 |
| tr_kpi_dia | 75 | 82 |
| ts_dias | 99 | 106 |
| ts_envios | 46 | 53 |
| ts_llegadas | 87 | 106 |
| uld_manual_entries | 414 | 417 |
| uld_return_documents | 23 | 17 |
| uld_returns | 162 | 164 |
| warehouse_receipts | 509 | 538 |
| warehouse_service_orders | 98 | 101 |
| workspace_sync_runs | 77 | 84 |
| ws_billing_charges | 176 | 191 |
| ws_invoices | 79 | 83 |

Son diferencias de la foto (producción seguía recibiendo datos mientras se bajaba, y hay subcolecciones aplanadas), no pérdidas de la carga. Se corrigen con el refresco.

## 4. Carga funcional: diferencias y su explicación
| Tabla propia | Copia | Esperado | Cargadas | Explicación | Resultado |
|---|---:|---:|---:|---|---|
| aereo_vuelos | 763 | 762 | 762 | -4 vuelo_duplicado_fusionado; +1 vuelo ficticio "sin vuelo" (placeholder:sin-vuelo) para bookings sin vuelo; +2 cargadas antes y quitadas despues de la referencia (no se borran) | Cuadra con diferencias explicadas |
| aereo_bookings | 1.169 | 1.173 | 1.173 | +4 cargadas antes y quitadas despues de la referencia (no se borran) | Cuadra con diferencias explicadas |
| aereo_bultos | 264.937 | 257.369 | 257.369 | -7534 bulto_sin_recepcion; -34 numero_de_pieza_repetido | Cuadra con diferencias explicadas |
| aereo_recepciones | 2.725 | 2.673 | 2.673 | -52 recepcion_sin_booking | Cuadra con diferencias explicadas |
| aereo_holds | 172 | 93 | 93 | -79 hold_sin_guia | Cuadra con diferencias explicadas |
| aereo_manifiestos | 48 | 40 | 40 | -8 manifiesto_sin_guia | Cuadra con diferencias explicadas |
| aereo_splits | 38 | 33 | 33 | -5 split_sin_manifiesto | Cuadra con diferencias explicadas |
| aereo_split_escaneos | 2.415 | 1.972 | 1.972 | -443 escaneo_sin_split | Cuadra con diferencias explicadas |
| aereo_uld_devoluciones | 164 | 188 | 188 | +17 devoluciones creadas desde los documentos de devolución (origen "doc:…", una por fila de uld_return_documentos); +7 cargadas antes y quitadas despues de la referencia (no se borran) | Cuadra con diferencias explicadas |
| aereo_ulds | 3.789 | 3.767 | 3.767 | -22 uld_sin_vuelo_o_tipo | Cuadra con diferencias explicadas |
| aereo_ordenes_entrega | 1.171 | 1.157 | 1.157 | -14 do_numero_repetido_o_vacio | Cuadra con diferencias explicadas |
| aereo_entregas_seguimiento | 1.897 | 1.118 | 1.118 | -770 seguimiento_sin_do; -9 seguimiento_repetido | Cuadra con diferencias explicadas |
| alm_cargos | 1.105 | 1.112 | 1.112 | +7 cargadas antes y quitadas despues de la referencia (no se borran) | Cuadra con diferencias explicadas |
| alm_recibos | 538 | 512 | 512 | -26 wr_numero_repetido_o_vacio | Cuadra con diferencias explicadas |
| alm_despachos | 106 | 87 | 87 | -19 booking_repetido_o_vacio | Cuadra con diferencias explicadas |
| alm_servicio_entregas | 34 | 22 | 22 | -12 entrega_sin_orden_numero_o_repetida | Cuadra con diferencias explicadas |
| alm_servicio_inspecciones | 23 | 19 | 19 | -4 inspeccion_sin_orden | Cuadra con diferencias explicadas |
| avi_vuelos | 201 | 202 | 202 | +1 cargadas antes y quitadas despues de la referencia (no se borran) | Cuadra con diferencias explicadas |

Exactas (sin diferencia): `aereo_retiros`, `aereo_liquidaciones`, `aereo_cargos`, `aereo_k9_dias`, `aereo_k9_facturas`, `trp_facturas`, `trp_proveedores`, `trp_cola_choferes`, `trp_tarifas`, `trp_llegadas`, `alm_liquidaciones`, `alm_documentos`, `alm_servicio_ordenes`, `alm_servicio_liquidaciones`, `alm_servicio_cargos`, `avi_liquidaciones`, `avi_pallet_tags`, `avi_guias`.



## 5. Sin cuadre 1:1 por diseño
- **clients / airfreight_clients / warehouse_service_clients / av_billing_clients** → `clientes`: Los 5 maestros de clientes de la referencia se unifican en una sola tabla (hallazgo H6): 14 clientes únicos.
- **av_awb_screenings (1.976)** → `aereo_screenings`: El screening propio es uno por booking (637); los 1.976 registros por AWB se conservan íntegros en screening_awb_screenings.
- **av_delivery_orders (679)** → `aereo_ordenes_entrega`: Órdenes de entrega de Avianca: se conservan íntegras en av_entrega_ordenes; todavía sin tabla funcional propia (pendiente de confirmar con el usuario).

## 6. Cómo leer los "pendientes"
Cada pendiente es un dato de la referencia que no encajó limpio (por ejemplo, un bulto cuya recepción no existe). **Nunca se pierde**: la fila queda en la copia íntegra (tablas de réplica) y el incidente en `conciliacion_pendientes` (10318 incidentes distintos). El detalle por motivo está en la hoja "Pendientes" del Excel. Los huérfanos de producción (por ejemplo 6.868 bultos sin recepción) son datos que la propia plataforma de referencia ya tenía incoherentes.

## 7. Cómo repetirla
`node wms/migracion/auditoria_conteos.mjs && C:\xampp\php\php.exe wms/migracion/json_a_xlsx.php && node wms/migracion/auditoria_a_md.mjs` (desde la raíz de Barry). Después del refresco de Firestore, se vuelve a correr y se compara con esta acta.
