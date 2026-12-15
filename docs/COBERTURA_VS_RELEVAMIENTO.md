# Lo construido vs. lo relevado

Generado 2026-12-15 por `wms/relevamiento/cobertura.mjs` a partir de las 173 colecciones del relevamiento. Criterio: **todo lo que no está marcado como hecho, parcial o superado figura como PENDIENTE** (nada se da por cubierto sin decirlo).

## 1. Resumen

| | Colecciones | % |
|---|---:|---:|
| ✅ Hecho | 3 | 1.7 % |
| 🟡 Parcial | 7 | 4.0 % |
| ♻️ Superado por el diseño | 6 | 3.5 % |
| ⏸ Aplazado | 15 | 8.7 % |
| ⬜ Pendiente | 142 | 82.1 % |
| **Cobertura funcional** (hecho + superado + ½ parcial) | | **7.2 %** |

La cobertura por colecciones subestima el trabajo hecho en lo transversal (seguridad, estados, auditoría, correcciones, acceso de clientes, diseño), que **no existe como colección en la referencia** o la supera: ver §4.

## 2. Por módulo

| Módulo | Colecciones | ✅ | 🟡 | ♻️ | ⏸ | ⬜ | Cobertura |
|---|---:|---:|---:|---:|---:|---:|---:|
| Accesos y usuarios | 6 | 2 | 2 | 0 | 0 | 2 | 50 % |
| Integraciones y automatizacion | 16 | 0 | 0 | 0 | 0 | 16 | 0 % |
| Mantenimiento y auditoria | 9 | 0 | 0 | 6 | 0 | 3 | 66.7 % |
| Aereo - nucleo operativo | 18 | 1 | 5 | 0 | 0 | 12 | 19.4 % |
| Armado de ULD | 6 | 0 | 0 | 0 | 0 | 6 | 0 % |
| Screening y K9 | 18 | 0 | 0 | 0 | 0 | 18 | 0 % |
| Avianca / Tampa (vista aerolinea) | 17 | 0 | 0 | 0 | 0 | 17 | 0 % |
| Transporte y DO | 21 | 0 | 0 | 0 | 0 | 21 | 0 % |
| Facturacion aerea | 11 | 0 | 0 | 0 | 0 | 11 | 0 % |
| Almacen y contenedores | 18 | 0 | 0 | 0 | 0 | 18 | 0 % |
| Servicios de bodega | 9 | 0 | 0 | 0 | 0 | 9 | 0 % |
| KPI y costos | 9 | 0 | 0 | 0 | 0 | 9 | 0 % |
| Productividad del personal | 15 | 0 | 0 | 0 | 15 | 0 | 0 % |

### Lo construido, colección por colección

| Colección | Estado | Equivalente en WMS_MCL / lo que falta |
|---|---|---|
| _agent_state | superado | estado de agentes automaticos de la plataforma vieja |
| _deletion_log | superado | nunca se borra nada: el borrado deja de existir |
| _uld_returns_correccion_log | superado | correcciones por script; ahora hay correccion controlada con libro |
| _uld_returns_uploaded_at_log | superado | correccion por script; ahora hay correccion controlada con libro |
| _warehouse_reassign_log | superado | reasignaciones por script; ahora hay correccion controlada (mover guia/booking) |
| airfreight_bookings | parcial | bookings y guias (awb_lines). Falta: hold, offload, split, estado de screening, pedido de retiro, documentos |
| airfreight_clients | parcial | clientes + contactos + direcciones + configuracion aerea. Falta: datos del certificado CCSSP y perfil de facturacion |
| airfreight_destinations | hecho | aeropuertos (con zona horaria) |
| airfreight_doc_receptions | parcial | recepciones con cierre forzado con motivo. Falta: chofer y camion, sync con AV, reconciliacion |
| airfreight_flights | parcial | vuelos con maquina de estados. Falta: vuelo compartido/provisional, ETD confirmado, varios destinos, documentos del vuelo |
| airfreight_physical_pieces | parcial | bultos (peso, medidas, embalaje, anulacion). Falta: asignacion a ULD, lectura por escaner |
| backup_express_line | superado | respaldo ad hoc de un cliente; reemplazado por auditoria y no-borrado |
| config | parcial | parametros y numeraciones. Faltan destinatarios de correo y banderas operativas |
| hp_acciones | aplazado | datos de personal y salarios: se deja para el final |
| hp_aparatos | aplazado | datos de personal y salarios: se deja para el final |
| hp_config | aplazado | datos de personal y salarios: se deja para el final |
| hp_empleado_tarifa | aplazado | datos de personal y salarios: se deja para el final |
| hp_empleados | aplazado | datos de personal y salarios: se deja para el final |
| hp_fichajes | aplazado | datos de personal y salarios: se deja para el final |
| hp_intentos | aplazado | datos de personal y salarios: se deja para el final |
| hp_liquidacion_montos | aplazado | datos de personal y salarios: se deja para el final |
| hp_liquidaciones | aplazado | datos de personal y salarios: se deja para el final |
| hp_log | aplazado | datos de personal y salarios: se deja para el final |
| hp_pallet_valor | aplazado | datos de personal y salarios: se deja para el final |
| hp_pallets | aplazado | datos de personal y salarios: se deja para el final |
| hp_pendientes | aplazado | datos de personal y salarios: se deja para el final |
| hp_productividad_semanas | aplazado | datos de personal y salarios: se deja para el final |
| hp_quincenas | aplazado | datos de personal y salarios: se deja para el final |
| mcl_user_actions | hecho | auditoria_movimientos + ficha de auditoria por registro |
| Roles | hecho | roles, permisos y usuario_rol con ABM completo |
| user_roles | parcial | usuarios + roles + aislamiento por cliente. Falta: permiso por usuario (ver cargos), los roles accounting/agent/distribuidor/vendor_admin/viewer/av_viewer/super_agent |

## 3. Los 18 defectos de la referencia

| # | Defecto | Estado | Cómo / cuándo |
|---:|---|---|---|
| 1 | No existe cobranza aerea | ⬜ pendiente | Fase de facturacion (recibos e imputaciones) |
| 2 | Dos fuentes de verdad en almacen | ⬜ pendiente | Fase de almacen: un solo pipeline cargo → factura |
| 3 | Booking sin estado real | ✅ hecho | Estados explicitos; el booking se deriva de sus guias |
| 4 | El despacho del vuelo no se propaga | ✅ hecho | No se cierra un vuelo con guias activas sin despachar |
| 5 | Cargos duplicados | ⬜ pendiente | Indice unico unidad+concepto+version en la liquidacion |
| 6 | Peso cobrable erroneo | ✅ hecho | Tope configurable (parametro) y aprobacion con permiso propio |
| 7 | Facturas anuladas sin reemplazo | ⬜ pendiente | Notas de credito con reemplazo obligatorio |
| 8 | Integridad referencial rota | ✅ hecho | Claves foraneas reales, nada se borra, estados en catalogo |
| 9 | ULD sin cerrar | ⬜ pendiente | Operacion aerea: el cierre de ULD condiciona el despacho |
| 10 | Holds abandonados | ⬜ pendiente | Operacion aerea: holds con SLA y alertas |
| 11 | Fecha de factura retroactiva | ⬜ pendiente | Facturacion: fecha de emision inmutable |
| 12 | Auditoria inconsistente | ✅ hecho | Un solo registro append-only, inmutable tambien en la base |
| 13 | Estados y banderas mezclados | ✅ hecho | Un campo de estado por entidad, en catalogo, con transiciones en datos |
| 14 | Datos de prueba y fechas centinela | 🟡 parcial | Ambientes separados y CHECK de fechas; falta validar fechas absurdas en todos los campos |
| 15 | Pendientes viejos de facturar | ⬜ pendiente | Tablero de sin facturar con antiguedad (liquidacion) |
| 16 | Integraciones fragiles | ⬜ pendiente | Colas de reintento y resolucion manual (fase de integraciones) |
| 17 | Pesos y medidas sin unidad original | ⬜ pendiente | Guardar valor original + unidad |
| 18 | Zona horaria | ✅ hecho | Todo en UTC y zona por aeropuerto |

Corregidos: **7 de 18**, parciales 1, pendientes 10.

## 4. Lo transversal (no existe como colección en la referencia)

| Capacidad | Estado |
|---|---|
| Máquina de estados en datos, validada en app y en la base; ABM de estados y transiciones | ✅ hecho |
| Auditoría inmutable, ficha por registro, correcciones y reversión con libro; puntos de no retorno editables | ✅ hecho |
| Nunca se borra (aplicación + triggers) y zona horaria UTC con zona por aeropuerto | ✅ hecho |
| Autor y fecha en cada tabla de acción (creado_por_id, actualizado_por_id, created_at, updated_at) + accesos denegados auditados + pantalla de auditoría legible; cubierto por pruebas de arquitectura | ✅ hecho |
| Seguridad de acceso: captcha, anti-robots, bloqueo, claves, CSP, cabeceras | ✅ hecho |
| Segundo factor (TOTP) para administradores | ⬜ pendiente |
| Aislamiento por cliente + roles de ámbito cliente + permisos externos | ✅ hecho |
| Parámetros y numeraciones editables | ✅ hecho |
| Diseño: tipografías, iconos, fondo HD, buscador de menú, menú de usuario | ✅ hecho |
| Notificaciones por correo reales (recuperación de clave hoy va al log) | ⬜ pendiente |
| Almacenamiento de archivos (documentos, fotos de sello, firmas) | ⬜ pendiente |
| Exportación a Excel/PDF y reportes | ⬜ pendiente |
| Respaldos y plan de recuperación | ⬜ pendiente |
| Puesta en producción (HTTPS, usuario de base sin DROP, variables seguras) | ⬜ pendiente |
| Migración de datos desde la referencia (maestros primero) | ⬜ pendiente |
| Aplicación para choferes (DO, tracking con GPS/QR/foto) | ⬜ pendiente |

## 5. Hallazgos del relevamiento

| # | Hallazgo | Estado | Qué hay / qué falta |
|---|---|---|---|
| H1 | Marítimo: acceso sin datos en la referencia | ⬜ pendiente | Decidido: módulo aparte con tablas relacionadas (maqueta hecha); faltan sus reglas |
| H2 | Perfil de cliente: un cliente por usuario, permisos por usuario | 🟡 parcial | Aislamiento por cliente y roles de ámbito cliente hechos; faltan permisos por usuario (ver cargos) |
| H3 | API v1 de clientes (solo consulta) con claves | ⬜ pendiente | Claves, límites de uso, endpoints de consulta y descarga |
| H4 | Documentos tipificados con versiones por guía/vuelo/retiro | ⬜ pendiente | Entidad documento + versiones + almacenamiento de archivos |
| H5 | Pedidos de retiro | ⬜ pendiente | Entidad con documentos y flujo del cliente |
| H6 | Maestro de clientes en 5 lugares | 🟡 parcial | Maestro único hecho; falta el mapeo de los 5 orígenes (migración) |
| H7 | Ingreso de datos del cliente: Sheets, API y Excel conviven | ⬜ pendiente | Importación de Excel (espera el ejemplo) y sincronización con hojas |
| H8 | Integridad: 30 campos con ids inexistentes y doble factura GVM | 🟡 parcial | Evitado en el diseño nuevo; la doble factura se revisa al migrar |
| H9 | Catálogo de 112 campos de estado | 🟡 parcial | Estados del aéreo y de la administración hechos; faltan los de los demás módulos |

## 6. Pendientes por módulo (lo que falta, en orden de dependencia)

- **Accesos y usuarios** (2): _api_audit_log, _api_keys
- **Integraciones y automatizacion** (16): _iac_config, _sheet_sync_alerts, _sheet_sync_configs, _sheet_sync_dry_runs, _sheet_sync_flight_audit, _sheet_sync_global, _sheet_sync_requests, _sheet_sync_runs, _sheet_sync_snapshots, _tracking_config, _transport_sheet_alerts, _transport_sheet_config, _transport_sheet_global, _transport_sheet_runs, airfreight_iac_config, workspace_sync_runs
- **Mantenimiento y auditoria** (3): _crosscheck_reports, _metrics_daily, _respaldo_documentos
- **Aereo - nucleo operativo** (12): airfreight_holds, airfreight_manifests, airfreight_pickup_vocab, airfreight_plans, airfreight_shippers_consignees, airfreight_split_scans, airfreight_splits, awb_delivery_status, awb_warehouse_notes, inv_af_guias, inv_guias, pickup_orders
- **Armado de ULD** (6): buildup_ulds, kpi_posiciones, uld_manual_entries, uld_return_documents, uld_returns, uld_types
- **Screening y K9** (18): av_awb_screening_docs, av_awb_screening_manual, av_awb_screening_runs, av_awb_screening_triggers, av_awb_screening_uploads, av_awb_screenings, av_screening_alerts, av_screening_certs, av_screening_emails, av_screening_settings, av_screening_triggers, k9_config, k9_dias, k9_envios, k9_facturas, screening_dryrun, screening_events, screening_settings
- **Avianca / Tampa (vista aerolinea)** (17): av_awb_logs, av_billing_clients, av_billing_config, av_buildup_ulds, av_config, av_delivery_orders, av_dg_dictionary, av_flight_awbs, av_flights, av_invoices, av_manifest_checks, av_manual_charges, av_pallet_tags, av_physical_pieces, av_warehouse_receipts, tampa_cargo_invoice_lines, tampa_cargo_invoices
- **Transporte y DO** (21): delivery_orders, delivery_tracking, driver_queue, tr_config, tr_facturas, tr_hechos_entrega, tr_hechos_recogida, tr_horarios, tr_kpi_dia, tr_meta, tr_pedidos, tr_proveedores, tr_tarifas, ts_config, ts_dias, ts_envios, ts_llegadas, ts_publico, vendor_handling_exclusiones, vendor_users, vendors
- **Facturacion aerea** (11): air_billing_charges, air_billing_profiles, air_billing_rate_cierre, air_client_notices, air_freight_rate_history, air_freight_rate_overrides, air_freight_rates, air_invoices, air_rate_client_overrides, air_rate_schedule, credit_notes
- **Almacen y contenedores** (18): billing_charges, billing_profiles, client_billing_config, client_billing_rates, clients, consignees, dispatch_loaded_pieces, dispatches, inventory_doc_logs, inventory_documents, inventory_documents_archive, invoices, rate_schedule, skid_deliveries, skid_monthly, storage_alert_runs, storage_alerts, warehouse_receipts
- **Servicios de bodega** (9): warehouse_service_clients, warehouse_service_orders, ws_billing_charges, ws_client_rate_overrides, ws_delivery_orders, ws_delivery_tracking, ws_inspection_logs, ws_invoices, ws_rate_schedule
- **KPI y costos** (9): costos_cargos, costos_lineas, kpi_costos_dia, kpi_costos_pedidos, kpi_guias, kpi_hechos_recepcion, kpi_meta, kpi_pedidos, kpi_targets
