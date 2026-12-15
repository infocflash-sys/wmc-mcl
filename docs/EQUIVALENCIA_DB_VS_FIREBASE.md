# ¿La base de WMS_MCL es igual a la de Firebase? Equivalencia campo por campo

Generado 2026-12-15 por `wms/relevamiento/equivalencia.mjs`.

**Objetivo (aclarado por el usuario): replicar el 100 % de la información contenida en Firebase en nuestro stack.** La *estructura* es distinta a propósito (Firebase es documental, MariaDB es relacional), pero **ningún dato puede quedar afuera**. Por eso el criterio de éxito no es "tablas iguales", sino:
1. **Destino definido para cada campo** de cada colección (columna, tabla hija o archivo adjunto). Este documento mide ese avance: hoy solo 5 de las 173 colecciones están mapeadas campo por campo.
2. **Nada se descarta en silencio:** todo documento migrado conserva además su **copia original íntegra** (JSON + huella) en una tabla de origen, de modo que lo que aún no tiene columna igualmente no se pierde.
3. **Conciliación demostrable:** por colección, igual cantidad de documentos, y las mismas sumas y conteos de control (importes, pesos, estados) antes y después.
4. **Exclusiones solo con autorización expresa** del usuario (secretos como claves de API, o datos personales sensibles que se cifran): se documentan, no se omiten.

WMS_MCL es una réplica *funcional*, relacional y corregida de la referencia; la estructura difiere, la información debe ser la misma.

## 1. Por qué no es igual (decisiones de diseño, no omisiones)

| Firebase (referencia) | WMS_MCL | Motivo |
|---|---|---|
| Documentos anidados (un booking trae `awb_lines[]`, `documents`, `change_log` adentro) | Tablas separadas con claves foráneas (`aereo_bookings` → `aereo_guias` → `aereo_recepciones` → `aereo_bultos`) | Base relacional ordenada; integridad referencial real (la referencia tenía 30 campos con ids inexistentes) |
| `status` + banderas sueltas (`hold`, `on_hand`, `dispatched`, `flight_status`…) | Un solo `estado_id` por entidad, catálogo `estados` y transiciones en datos | Defecto #3, #4 y #13 de la referencia |
| Borrado físico (`_deletion_log` con 5.635 borrados) | Nada se borra: se cambia de estado (triggers en la base) | Regla del proyecto |
| `change_log` en 2 formatos y `audit_log` dentro de cada guía | `auditoria_movimientos` + `historial_estados` + `correcciones`, inmutables | Defecto #12 |
| 5 maestros de clientes (`airfreight_clients`, `clients`, `warehouse_service_clients`, …) | Un único `clientes` + configuración por módulo | Hallazgo H6 |
| Fechas ISO mezcladas, sin zona | UTC + zona horaria por aeropuerto | Defecto #18 |
| Identificadores de texto aleatorios | Ids numéricos con claves foráneas | Convención del proyecto |

## 2. Equivalencia campo por campo (campos con presencia ≥ 3 % en la referencia)

| Colección de la referencia | Campos en bruto | Conceptos | ✅ igual | 🔁 derivado | ♻️ reemplazado | ⬜ pendiente | 🚫 no replicar | Cubierto |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| airfreight_clients | 83 | 68 | 14 | 2 | 0 | 52 | 0 | **23.5 %** |
| airfreight_flights | 89 | 32 | 6 | 8 | 2 | 14 | 2 | **53.3 %** |
| airfreight_bookings | 520 | 280 | 18 | 5 | 4 | 253 | 0 | **9.6 %** |
| airfreight_doc_receptions | 43 | 43 | 5 | 14 | 1 | 22 | 1 | **47.6 %** |
| airfreight_physical_pieces | 18 | 18 | 10 | 2 | 0 | 6 | 0 | **66.7 %** |
| **Total** | 753 | **441** | | | | | | **20.8 %** |

*Conceptos = campos en bruto colapsando estructuras que se repiten (p. ej. cada tipo de documento trae url, filename, version, history…: cuenta como un concepto). Cubierto = (igual + derivado + reemplazado) ÷ (conceptos − no replicar).* Cubre solo las 5 colecciones que ya tienen contraparte; las otras 168 de la referencia aún no tienen equivalente (ver `COBERTURA_VS_RELEVAMIENTO.md`: cobertura funcional global 7,2 % de las colecciones).

## 3. Detalle por colección

### airfreight_clients

| Estado | Equivalente en WMS_MCL / lo que falta | Campos de la referencia |
|---|---|---|
| 🔁 derivado | cliente_contactos con tipo (avisos por correo: falta el envio) | 2: `notify_emails, notify_emails[]` |
| ✅ igual | aereo_clientes_config.modo_screening | 1: `iac_mode` |
| ✅ igual | aereo_clientes_config.solo_pedido_retiro | 1: `pickup_request_only` |
| ✅ igual | aereo_clientes_config.tipo_booking_defecto_id | 1: `booking_type` |
| ✅ igual | aereo_clientes_config.transporte_habilitado | 1: `transportation_enabled` |
| ✅ igual | cliente_contactos (nombre, email, tipo) | 2: `contacts, contacts[]` |
| ✅ igual | cliente_direcciones (tipo fiscal) | 1: `billing.billing_address` |
| ✅ igual | clientes.created_at | 1: `created_at` |
| ✅ igual | clientes.estado_id | 1: `active` |
| ✅ igual | clientes.identificacion_fiscal | 1: `billing.tax_id` |
| ✅ igual | clientes.nombre | 1: `name` |
| ✅ igual | clientes.plazo_pago_dias | 2: `billing.payment_terms_days, billing.payment_terms_label` |
| ✅ igual | clientes.razon_social | 1: `billing.company_legal_name` |
| ⬜ pendiente | datos del certificado de screening (CCSSP) del cliente | 11: `ccsssp_short_name, ccsssp_format, ccsssp_logo_right_url, ccsssp_phone, ccsssp_email, ccsssp_signature_url, ccsssp_tsa_number, ccsssp_logo_url … (+3)` |
| ⬜ pendiente | opciones operativas del cliente (documentos masivos, skids, control de ULD) | 7: `bulk_docs_upload_enabled, bulk_docs_precheck_high, bulk_docs_require_pdf, bulk_docs_excel_is_import_man, skids, uld_control_access, requires_agent` |
| ⬜ pendiente | perfil de facturacion y cargos automaticos (fase de liquidacion) | 33: `billing.bup_pickup_enabled, billing.all_in_flat_rate, billing.wooden_pallets_enabled, billing.screening_rate, billing.bup_pickup_rate, billing.drop_off_bup_rate, billing.handling_bup_rate, billing.auto_charges_enabled … (+25)` |
| ⬜ pendiente | sin equivalente aun | 1: `billing` |

### airfreight_flights

| Estado | Equivalente en WMS_MCL / lo que falta | Campos de la referencia |
|---|---|---|
| 🔁 derivado | aereo_vuelos.destino_aeropuerto_id (hoy un solo destino; la referencia admite varios) | 2: `destinations, destinations[]` |
| 🔁 derivado | historial_estados (fecha del cierre) | 1: `dispatched_at` |
| 🔁 derivado | historial_estados (reapertura con motivo) | 2: `reopened_by, reopened_at` |
| 🔁 derivado | se obtiene de los bookings del vuelo | 3: `clientes, clientes[].id, clientes[].nombre` |
| ✅ igual | aereo_vuelos.aerolinea_id | 1: `airline` |
| ✅ igual | aereo_vuelos.corte_documentos (UTC) | 1: `cutoff_datetime` |
| ✅ igual | aereo_vuelos.creado_por_id | 1: `created_by` |
| ✅ igual | aereo_vuelos.created_at | 1: `created_at` |
| ✅ igual | aereo_vuelos.numero_vuelo | 1: `flight_number` |
| ✅ igual | aereo_vuelos.salida_programada (UTC) | 1: `flight_datetime` |
| 🚫 no replicar | bandera tecnica de la plataforma vieja | 2: `booking_updated, flight_instance_key` |
| ⬜ pendiente | armado del vuelo (fase de operacion aerea) | 2: `built_at, built_by` |
| ⬜ pendiente | atributos del vuelo (compartido, ETD, tipo de avion, provisional) | 6: `compartido, etd_confirmed, was_modified, aircraft_type, from_modification, vuelo_provisional` |
| ⬜ pendiente | documentos del vuelo con versiones | 6: `doc_pallet_control, doc_distribucion, doc_do_tsa_files, doc_manifesto_files, doc_distribucion_files, doc_import_awb_files` |
| ♻️ reemplazado | aereo_vuelos.estado_id (un solo estado) | 2: `status, flight_status` |

### airfreight_bookings

| Estado | Equivalente en WMS_MCL / lo que falta | Campos de la referencia |
|---|---|---|
| 🔁 derivado | se obtiene del vuelo / del cliente | 4: `flight_number, airline, client_name, destination_id` |
| 🔁 derivado | suma de aereo_guias.piezas_declaradas | 1: `pieces` |
| ✅ igual | aereo_bookings.cliente_id | 1: `client_id` |
| ✅ igual | aereo_bookings.creado_por_id | 1: `created_by` |
| ✅ igual | aereo_bookings.created_at | 1: `created_at` |
| ✅ igual | aereo_bookings.tipo_booking_id | 1: `booking_type` |
| ✅ igual | aereo_bookings.vuelo_id | 1: `flight_id` |
| ✅ igual | aereo_guias.awb_normalizado | 3: `awb_numbers_normalized, awb_numbers_normalized[], awb_lines[].awb_number` |
| ✅ igual | aereo_guias.awb_origen_normalizado | 1: `awb_1st_leg` |
| ✅ igual | aereo_guias.peso_bruto_kg | 2: `weight, awb_lines[].weight` |
| ✅ igual | aereo_guias.peso_cobrable_kg | 2: `chargeable_weight, awb_lines[].chargeable_weight` |
| ✅ igual | aereo_guias.tiene_baterias_litio | 3: `battery, awb_lines[].battery, awb_lines[].sheet_base.battery` |
| ✅ igual | aereo_guias.tiene_mercancia_peligrosa | 2: `ddgg, awb_lines[].ddgg` |
| ⬜ pendiente | agente del booking | 1: `agent_name` |
| ⬜ pendiente | atributos de la linea de guia (segundo tramo, ULD, bodega, SLAC) | 20: `awb_2nd_leg, uld_type, warehouse_status, is_ref_line, line_number, tracking_refs, slacs, awb_lines[].tracking_refs … (+12)` |
| ⬜ pendiente | documentos con versiones (por guia y por booking) | 5: `documents, awb_lines[].documents, awb_lines[].doc_mcl_transfer_files, awb_lines[].doc_screening_cert, doc_screening_cert` |
| ⬜ pendiente | holds y retencion de carga | 5: `hold, on_hand, awb_lines[].on_hand, awb_lines[].hold, awb_lines[].sheet_base.hold` |
| ⬜ pendiente | pedido de retiro en la aerolinea | 77: `ready_for_pickup, pickup_from, last_day_free, awb_lines[].pickup_from, awb_lines[].ready_for_pickup, awb_lines[].last_day_free, awb_lines[].pickup_requested, awb_lines[].sheet_base.pickup_from … (+69)` |
| ⬜ pendiente | screening (estado, piezas, eventos, detalle) | 16: `screening_pieces_total, screening_status, screening_events, screening_events[], awb_lines[].screening_status, awb_lines[].screening_pieces_screened, awb_lines[].screening_details, screening_details … (+8)` |
| ⬜ pendiente | sin equivalente aun | 123: `awb_lines, awb_lines[].dispatched, awb_lines[].uld_airline, awb_lines[].dispatched_at, awb_lines[].pieces, awb_lines[].drop_off_time, awb_lines[].dispatched_by, awb_lines[].verified_chw … (+115)` |
| ⬜ pendiente | split y offload de guias | 6: `awb_lines[].split_from, awb_lines[].split, awb_lines[].sheet_base.split, awb_lines[].sheet_base.split_from, split_from, split` |
| ♻️ reemplazado | aereo_bookings.estado_id (derivado de sus guias) | 1: `status` |
| ♻️ reemplazado | auditoria_movimientos + historial_estados (un solo registro) | 3: `change_count, modified_seen, change_log` |

### airfreight_doc_receptions

| Estado | Equivalente en WMS_MCL / lo que falta | Campos de la referencia |
|---|---|---|
| 🔁 derivado | aereo_guias.awb_normalizado | 3: `awb_number, awb_2nd_leg, awb_normalized` |
| 🔁 derivado | aereo_guias.awb_origen_normalizado | 1: `awb_1st_leg` |
| 🔁 derivado | aereo_guias.peso_bruto_kg | 1: `weight` |
| 🔁 derivado | aereo_guias.peso_cobrable_kg | 1: `chargeable_weight` |
| 🔁 derivado | aereo_guias.piezas_declaradas | 1: `pieces` |
| 🔁 derivado | aereo_guias.tiene_baterias_litio | 1: `has_lb` |
| 🔁 derivado | aereo_guias.tiene_mercancia_peligrosa | 1: `has_dg` |
| 🔁 derivado | aereo_recepciones.guia_id → aereo_guias.booking_id | 1: `booking_id` |
| 🔁 derivado | cliente / vuelo de la guia | 3: `client_name, destination, flight_number` |
| 🔁 derivado | guia → booking → vuelo | 1: `flight_id` |
| ✅ igual | aereo_recepciones.creado_por_id | 1: `created_by` |
| ✅ igual | aereo_recepciones.created_at | 1: `created_at` |
| ✅ igual | aereo_recepciones.observaciones | 1: `observations` |
| ✅ igual | aereo_recepciones.tipo_carga_id | 1: `cargo_type` |
| ✅ igual | aereo_recepciones.updated_at | 1: `updated_at` |
| 🚫 no replicar | indice interno: la guia es una entidad propia | 1: `awb_index` |
| ⬜ pendiente | atributos de la recepcion (MAWB, embarcador, ULD, bodega, agente, copia del AWB) | 12: `mawb_number, shipper_name, consignee_name, uld_number, cargo_type_label, bup_number, warehouse_type, awb_copy_url … (+4)` |
| ⬜ pendiente | datos del chofer y camion | 5: `driver_name, driver_id_number, driver_plate, driver_company, driver_id_url` |
| ⬜ pendiente | sincronizacion con el modulo AV | 5: `av_sync_flight_id, av_sync_awb_id, av_sync_error, av_sync_status, av_sync_at` |
| ♻️ reemplazado | aereo_recepciones.estado_id | 1: `status` |

### airfreight_physical_pieces

| Estado | Equivalente en WMS_MCL / lo que falta | Campos de la referencia |
|---|---|---|
| 🔁 derivado | guia de la recepcion | 2: `awb_number, awb_1st_leg` |
| ✅ igual | aereo_bultos.codigo_barras | 1: `barcode` |
| ✅ igual | aereo_bultos.creado_por_id | 1: `created_by` |
| ✅ igual | aereo_bultos.created_at | 1: `created_at` |
| ✅ igual | aereo_bultos.largo_cm / ancho_cm / alto_cm | 3: `length_cm, width_cm, height_cm` |
| ✅ igual | aereo_bultos.numero_pieza | 1: `piece_number` |
| ✅ igual | aereo_bultos.peso_kg | 1: `weight_kg` |
| ✅ igual | aereo_bultos.recepcion_id | 1: `doc_reception_id` |
| ✅ igual | aereo_bultos.tipo_embalaje | 1: `packing_type` |
| ⬜ pendiente | asignacion del bulto a una ULD | 1: `uld_id` |
| ⬜ pendiente | condicion fisica, notas y ubicacion en bodega | 4: `warehouse_number, condition, notes, dist_comment` |
| ⬜ pendiente | peso volumetrico calculado | 1: `vol_weight_kg` |

## 4. Estructuras NUEVAS en WMS_MCL que la referencia no tiene

| Tabla | Para qué existe |
|---|---|
| estado_transiciones / puntos_no_retorno / correcciones | Máquina de estados en datos, reglas de bloqueo editables y libro inmutable de correcciones |
| parametros / numeraciones | Configuración editable sin tocar código; numeración atómica de documentos |
| roles.ambito / permisos.externo / usuarios.cliente_id | Perfil único de cliente con aislamiento de datos |
| recuperaciones_clave | Recuperación de clave segura (solo el hash, un solo uso) |
| cliente_contactos / cliente_direcciones | Ficha de cliente (en la referencia eran arreglos dentro del cliente) |
| creado_por_id / actualizado_por_id en cada tabla | Quién y cuándo en la propia tabla (la referencia solo guardaba `created_by` como texto en algunas) |
