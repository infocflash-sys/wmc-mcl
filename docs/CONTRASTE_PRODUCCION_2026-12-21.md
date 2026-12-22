# Contraste contra producción de MCL — 21/12/2026

Segundo contraste (el primero fue la foto del 14/12). Soporte de MCL sigue modificando la plataforma, así que se refrescó el caché local (solo lectura).

**Cómo se hizo:** sesión de Google renovada por el usuario; `node wms/exportar.mjs --refrescar --omitir-muestras` (88.102 lecturas ≈ USD 0,05). Antes se respaldó el caché del 14/12 para comparar documento por documento. `node wms/verificar_solo_lectura.mjs`: 0 escrituras.

**Incidente corregido en el momento:** esa corrida reemplazó por muestras de 3.000 documentos las copias completas de 6 colecciones grandes (`airfreight_physical_pieces` 260.011, `av_awb_logs` 36.015, `_sheet_sync_alerts` 21.443, `_sheet_sync_runs` 7.642, `air_billing_charges` 5.871, `_deletion_log` 5.645). Se restauraron del respaldo (siguen con la foto del 14/12) y su manifiesto. **Pendiente:** el script debe proteger las colecciones que ya están completas (hoy solo omite las marcadas como muestra) y, si se quiere ponerlas al día, bajarlas completas (~330.000 lecturas ≈ USD 0,20, a confirmar).

## Qué cambió en producción entre el 14/12 y el 21/12
- **96 de 170 colecciones** tienen documentos nuevos, cambiados o borrados. Crecimiento operativo normal: bookings 1.148 → 1.169, vuelos 746 → 763, guías `kpi_guias` 3.533 → 3.585, facturas aéreas 659 → 680, vuelos Avianca 194 → 201, guías Avianca 2.024 → 2.184, entregas de transporte 613 → 669 y recogidas 816 → 866.
- **Facturación aérea:** 680 liquidaciones (655 emitidas por USD 1.528.969,04 y 25 anuladas), contra 634 por USD 1.462.501,45 el 14/12. Las anuladas no cambiaron.
- **`airfreight_bookings.status` sigue siendo siempre `submitted`** (1.169 de 1.169): el defecto del estado del booking sigue en producción.
- **2 colecciones nuevas:** `air_freight_rate_periods` (flete por períodos: tarifa por kg + recargo de combustible = all-in, con `desde`/`hasta`, `anulada`, `ediciones`; hay 1 período, 15–21/12) y `screening_reproceso` (3 pedidos de reproceso del screening del 18/12: "claude (OK Diego 18/12)", desde el 01/09, con `reparse`).
- **9 colecciones con campos nuevos:**
  - `airfreight_bookings`: `screening_by_awb` (estado de screening **por AWB**: piezas, piezas certificadas, `over`, `rule: sum`, agente, representante, certificados), `screening_over`, `screening_recalc_at`, `lb_recepcion`. 352 bookings ya lo tienen.
  - `air_rate_schedule`: `client_minimums` (mínimo por cliente y concepto; hoy 1 caso: DG Documentary Compliance, un cliente con mínimo 100). Antes figuraba como "mínimos por cliente sin regla confirmada".
  - `air_freight_rate_history` (+`periodo_id`), `air_freight_rate_overrides` (+`created_at/by`), `av_flights` (+`status_manual_at`), `uld_return_documents` (+`edited_by`, `historial`, `edited_at`), `screening_dryrun` (+pedido/reparse), `screening_events` (+`mismatch`), `_transport_sheet_runs` (+`reasignables_vivas`).
- **Screening de MCL mejoró entre ambas fotos** (soporte reprocesó el 18/12): sin coincidencia 277 → 61; "Screened pieces exceed booking pieces" (error) 32 → 0 (quedan 18 coincidencias y 4 duplicados con esa nota); aparece el estado **`ignored_av`** (54 guías de Avianca sin booking en Aéreo: "se controla en el módulo AV") y un error nuevo "La guía es distinta a cada lado de la coma" (5). "No AWB lines found" bajó de 90 a 66.

## Qué se hizo en la réplica por este contraste
- **Motor de screening por AWB:** se suman los dos comportamientos nuevos de producción: línea "guía distinta a cada lado de la coma" (estado `awb_distinto`, pendiente de resolución) y guía de Avianca sin booking en Aéreo (estado `ignorada_av`, no es error ni va a la cola). Con prueba.
- El tope de piezas ya estaba corregido en la réplica (la línea que excede queda pendiente en vez de sumarse); producción llegó al mismo resultado con la regla `sum` por AWB.

## Pendiente que deja este contraste (no hecho)
1. **Screening por AWB dentro del booking** (`screening_by_awb`): hoy la réplica acumula piezas por booking; producción guarda estado y piezas certificadas **por AWB**. Evaluar pasarlo a nivel guía.
2. **Flete por períodos** [22/12: datos replicados en `aereo_flete_periodos`; la regla de aplicación sigue sin confirmar, ver seguimiento] (`air_freight_rate_periods`) y **mínimos por cliente** (`client_minimums`): relevar la regla exacta (solo hay 1 período y 1 mínimo) antes de replicar.
3. Recargar la base local con el caché nuevo (hoy MariaDB tiene los datos del 14/12): requiere regenerar el esquema (2 colecciones y 9 campos nuevos) y una carga limpia; `conciliar:referencia` es idempotente. No se hizo para no pisar la base de trabajo sin tu OK.
4. Proteger `exportar.mjs` contra el reemplazo de colecciones completas por muestras.
