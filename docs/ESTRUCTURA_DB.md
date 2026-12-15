# Estructura de la base de datos (WMS MCL)

Generado por `php artisan wms:estructura-db` leyendo la base real (wms_mcl, 2026-12-15). **No editar a mano.**

**322 tablas · 989 claves foráneas · 512 triggers · 248 restricciones CHECK · 194 tablas con `estado_id`.**

Reglas que atraviesan todo el esquema: ninguna tabla de negocio permite `DELETE` (trigger `*_no_delete`); toda tabla con `estado_id` valida el cambio de estado contra `estado_transiciones` (trigger `*_transicion`); `auditoria_movimientos`, `historial_estados` y `correcciones` son además inmutables (no se actualizan). Los nombres están en español y en plural; la clave foránea es `<tabla_singular>_id`.

## 1. Tablas por módulo

### Nucleo: estados, auditoria y correcciones

| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |
|---|---|---:|---:|---|---|
| **auditoria_movimientos** | Bitacora inmutable de todo movimiento (antes/despues, IP, motivo) | 12 | 234 | `usuario_id` → usuarios | inmutable, no-borrar, CHECK |
| **correcciones** | Libro inmutable de correcciones de campos y estados forzados | 10 | 0 | `revierte_id` → correcciones<br>`usuario_id` → usuarios | inmutable, no-borrar |
| **estados** | Catalogo unico de estados por tipo de elemento (usuario, vuelo, guia...) | 12 | 67 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios | no-borrar |
| **estado_transiciones** | Maquina de estados en datos: a que estado puede pasar cada estado | 10 | 87 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_destino_id` → estados<br>`estado_origen_id` → estados | no-borrar |
| **historial_estados** | Linea de tiempo inmutable de cada cambio de estado (quien, cuando, motivo) | 8 | 112 | `estado_anterior_id` → estados<br>`estado_nuevo_id` → estados<br>`usuario_id` → usuarios | inmutable, no-borrar |
| **puntos_no_retorno** | Reglas editables: desde que estado ya no se corrige | 11 | 8 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_bloqueante_id` → estados<br>`estado_id` → estados | transiciones, no-borrar |

### Acceso y configuracion

| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |
|---|---|---:|---:|---|---|
| **modulos** | Modulos del sistema (administracion, aereo, almacen, maritimo) | 8 | 5 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **numeraciones** | Contadores de documentos (factura, recibo...), solo avanzan | 12 | 4 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **parametros** | Parametros de configuracion con tipo, rango y valor por defecto | 15 | 4 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **permisos** | Permisos modulo.recurso.accion (algunos marcados externos) | 10 | 74 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`modulo_id` → modulos | transiciones, no-borrar |
| **recuperaciones_clave** | Enlaces de recuperacion de clave (solo el hash, de un solo uso) | 8 | 0 | `usuario_id` → usuarios | no-borrar |
| **roles** | Roles (ambito interno o cliente) | 10 | 4 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **rol_permiso** | Que permisos tiene cada rol (quitar = inactivo) | 8 | 121 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`permiso_id` → permisos<br>`rol_id` → roles | transiciones, no-borrar |
| **usuarios** | Usuarios; los externos pertenecen a UN cliente | 15 | 1 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **usuario_rol** | Que roles tiene cada usuario (quitar = inactivo) | 8 | 1 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`rol_id` → roles<br>`usuario_id` → usuarios | transiciones, no-borrar |

### Maestros compartidos

| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |
|---|---|---:|---:|---|---|
| **aerolineas** | Aerolineas y su prefijo de guia | 9 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **aeropuertos** | Aeropuertos con zona horaria | 11 | 6 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **clientes** | Maestro unico de clientes | 14 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **cliente_contactos** | Contactos de un cliente (uno principal) | 13 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **cliente_direcciones** | Direcciones de un cliente (fiscal, comercial, entrega, retiro) | 14 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |

### Carga aerea

| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |
|---|---|---:|---:|---|---|
| **aereo_awb_almacen_notas** |  | 14 | 0 | `actualizado_por_id` → usuarios<br>`awb_id` → aereo_awb_almacen_notas<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`forzado_por_id` → acceso_roles | transiciones, no-borrar |
| **aereo_awb_almacen_notas_historial** |  | 7 | 0 | `padre_id` → aereo_awb_almacen_notas<br>`por_id` → acceso_roles | no-borrar |
| **aereo_awb_entrega_estado** |  | 12 | 0 | `actualizado_por_id` → usuarios<br>`awb_id` → aereo_awb_entrega_estado<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **aereo_awb_entrega_estado_historial** |  | 8 | 0 | `padre_id` → aereo_awb_entrega_estado | no-borrar |
| **aereo_bookings** | Reservas de un cliente en un vuelo | 11 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`tipo_booking_id` → aereo_tipos_booking<br>`vuelo_id` → aereo_vuelos | transiciones, no-borrar |
| **aereo_bookings_firebase** |  | 97 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`registro_principal_id` → aereo_bookings<br>`released_por_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **aereo_bookings_firebase_auditoria_bitacora** |  | 8 | 0 | `padre_id` → aereo_bookings_firebase | no-borrar |
| **aereo_bookings_firebase_change_bitacora** |  | 11 | 0 | `padre_id` → aereo_bookings_firebase | no-borrar, CHECK |
| **aereo_bookings_firebase_cut_pallets** |  | 6 | 0 | `padre_id` → aereo_bookings_firebase | no-borrar |
| **aereo_bultos** | Bultos escaneados en una recepcion (nunca se borran: se anulan) | 14 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`recepcion_id` → aereo_recepciones | transiciones, no-borrar, CHECK |
| **aereo_bultos_firebase** |  | 31 | 0 | `actualizado_por_id` → usuarios<br>`awb_corregida_por_id` → acceso_roles<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`registro_principal_id` → aereo_bultos<br>`uld_id` → uld_armado_ulds | transiciones, no-borrar |
| **aereo_clientes_config** | Configuracion aerea de cada cliente | 11 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`tipo_booking_defecto_id` → aereo_tipos_booking | transiciones, no-borrar |
| **aereo_destinos** |  | 11 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **aereo_embarcadores_consignatarios** |  | 11 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **aereo_guias** | Guias aereas (AWB): unidad que se recibe y despacha | 15 | 0 | `actualizado_por_id` → usuarios<br>`booking_id` → aereo_bookings<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **aereo_holds** |  | 19 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`guia_id` → aereo_guias<br>`instruccion_por_id` → usuarios | transiciones, no-borrar |
| **aereo_holds_firebase** |  | 41 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`instruction_por_id` → acceso_roles<br>`registro_principal_id` → aereo_holds | transiciones, no-borrar, CHECK |
| **aereo_inv_af_guias** |  | 57 | 0 | `actualizado_por_id` → usuarios<br>`av_vuelo_id` → av_vuelos<br>`booking_id` → aereo_bookings_firebase<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`vuelo_id` → aereo_vuelos_firebase | transiciones, no-borrar, CHECK |
| **aereo_inv_guias** |  | 49 | 0 | `actualizado_por_id` → usuarios<br>`af_vuelo_id` → aereo_vuelos_firebase<br>`av_awb_id` → av_vuelo_awbs<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`vuelo_id` → av_vuelos | transiciones, no-borrar, CHECK |
| **aereo_manifiestos** |  | 25 | 0 | `actualizado_por_id` → usuarios<br>`awb_normalized_id` → aereo_manifiestos<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **aereo_manifiestos_bolsas** |  | 7 | 0 | `padre_id` → aereo_manifiestos | no-borrar |
| **aereo_planes** |  | 31 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **aereo_recepciones** | Recepcion fisica de una guia en bodega | 9 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`guia_id` → aereo_guias<br>`tipo_carga_id` → aereo_tipos_carga | transiciones, no-borrar |
| **aereo_recepciones_firebase** |  | 66 | 0 | `actualizado_por_id` → usuarios<br>`creada_desde_split_de_id` → aereo_recepciones_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`registro_principal_id` → aereo_recepciones | transiciones, no-borrar |
| **aereo_retiro_ordenes** |  | 22 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **aereo_retiro_ordenes_lineas** |  | 14 | 0 | `padre_id` → aereo_retiro_ordenes | no-borrar |
| **aereo_retiro_vocab** |  | 19 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`normalizado_id` → aereo_retiro_vocab<br>`revisado_por_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **aereo_splits** |  | 28 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`manifiesto_id` → aereo_manifiestos | transiciones, no-borrar, CHECK |
| **aereo_split_escaneos** |  | 16 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`split_id` → aereo_manifiestos | transiciones, no-borrar |
| **aereo_tipos_booking** | Catalogo de tipos de booking | 9 | 4 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **aereo_tipos_carga** | Catalogo de tipos de carga de una recepcion | 8 | 2 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **aereo_vuelos** | Vuelos de una aerolinea (horas en UTC) | 13 | 0 | `actualizado_por_id` → usuarios<br>`aerolinea_id` → aerolineas<br>`creado_por_id` → usuarios<br>`destino_aeropuerto_id` → aeropuertos<br>`estado_id` → estados<br>`origen_aeropuerto_id` → aeropuertos | transiciones, no-borrar, CHECK |
| **aereo_vuelos_firebase** |  | 56 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`registro_principal_id` → aereo_vuelos | transiciones, no-borrar, CHECK |
| **aereo_vuelos_firebase_clientes** |  | 6 | 0 | `id_id` → clientes_firebase<br>`padre_id` → aereo_vuelos_firebase | no-borrar |
| **aereo_vuelos_firebase_doc_distribucion_archivos** |  | 11 | 0 | `padre_id` → aereo_vuelos_firebase | no-borrar, CHECK |
| **aereo_vuelos_firebase_doc_do_tsa_archivos** |  | 11 | 0 | `padre_id` → aereo_vuelos_firebase | no-borrar, CHECK |
| **aereo_vuelos_firebase_doc_import_awb_archivos** |  | 11 | 0 | `padre_id` → aereo_vuelos_firebase | no-borrar, CHECK |
| **aereo_vuelos_firebase_doc_manifesto_archivos** |  | 11 | 0 | `padre_id` → aereo_vuelos_firebase | no-borrar, CHECK |
| **aereo_vuelos_firebase_vuelo_editado_de** |  | 8 | 0 | `padre_id` → aereo_vuelos_firebase | no-borrar |

### Framework (tecnicas)

| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |
|---|---|---:|---:|---|---|
| **cache** | Cache del framework | 3 | 0 | — | — |
| **cache_locks** | Bloqueos de cache del framework | 3 | 0 | — | — |
| **failed_jobs** | Trabajos fallidos del framework | 7 | 0 | — | — |
| **jobs** | Cola de trabajos del framework | 7 | 0 | — | — |
| **job_batches** | Lotes de trabajos del framework | 10 | 0 | — | — |
| **migrations** | Registro de migraciones aplicadas | 3 | 71 | — | — |
| **sessions** | Sesiones del framework (unica excepcion a no-borrado) | 6 | 0 | — | — |

### Otras

| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |
|---|---|---:|---:|---|---|
| **acceso_api_auditoria_bitacora** |  | 55 | 0 | `actualizado_por_id` → usuarios<br>`booking_id` → aereo_bookings_firebase<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`proveedor_id` → transp_proveedores_vendors<br>`vuelo_id` → aereo_vuelos_firebase | transiciones, no-borrar, CHECK |
| **acceso_config** |  | 56 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`impersonar_id` → acceso_roles<br>`origen_actualizado_por_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **acceso_config_interno_recipients** |  | 6 | 0 | `padre_id` → acceso_config | no-borrar |
| **acceso_config_mcl_cc_recipients** |  | 6 | 0 | `padre_id` → acceso_config | no-borrar |
| **acceso_mcl_usuario_actions** |  | 21 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`solicitado_por_id` → acceso_usuario_roles | transiciones, no-borrar, CHECK |
| **acceso_roles** |  | 8 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **acceso_usuario_roles** |  | 17 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **almacen_almacenaje_alertas** |  | 17 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → almacen_cliente_facturacion_config<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`wr_id` → almacen_inventory_documentos | transiciones, no-borrar, CHECK |
| **almacen_almacenaje_alerta_corridas** |  | 15 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`requested_por_correo_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **almacen_clientes** |  | 13 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **almacen_clientes_consignatarios** |  | 7 | 0 | `padre_id` → almacen_clientes | no-borrar |
| **almacen_clientes_correo_recipients** |  | 11 | 0 | `padre_id` → almacen_clientes | no-borrar |
| **almacen_clientes_embarcadores** |  | 10 | 0 | `padre_id` → almacen_clientes | no-borrar |
| **almacen_cliente_facturacion_config** |  | 10 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **almacen_cliente_facturacion_tarifas** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → almacen_cliente_facturacion_config<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`tarifa_id` → almacen_tarifa_tarifario | transiciones, no-borrar |
| **almacen_consignatarios** |  | 10 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **almacen_despachos** |  | 49 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`factura_id` → almacen_facturas | transiciones, no-borrar, CHECK |
| **almacen_despachos_corrections** |  | 7 | 0 | `padre_id` → almacen_despachos | no-borrar, CHECK |
| **almacen_despachos_linea_allocations** |  | 12 | 0 | `padre_id` → almacen_despachos<br>`wr_id` → almacen_inventory_documentos | no-borrar |
| **almacen_despachos_return_events** |  | 12 | 0 | `padre_id` → almacen_despachos | no-borrar |
| **almacen_despacho_loaded_piezas** |  | 16 | 0 | `actualizado_por_id` → usuarios<br>`codigo_barras_id` → almacen_despacho_loaded_piezas<br>`creado_por_id` → usuarios<br>`despacho_id` → almacen_despachos<br>`estado_id` → estados<br>`wr_id` → almacen_inventory_documentos<br>`wr_linea_id` → otros_sub_lineas | transiciones, no-borrar |
| **almacen_facturacion_cargos** |  | 36 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → almacen_clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`factura_id` → almacen_facturas<br>`tarifa_id` → almacen_tarifa_tarifario | transiciones, no-borrar |
| **almacen_facturacion_profiles** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → almacen_clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **almacen_facturacion_profiles_contactos** |  | 11 | 0 | `padre_id` → almacen_facturacion_profiles | no-borrar |
| **almacen_facturas** |  | 42 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → almacen_clientes<br>`creado_por_id` → usuarios<br>`despacho_id` → almacen_despachos<br>`estado_id` → estados<br>`origen_creado_por_id` → acceso_roles<br>`profile_id` → almacen_facturacion_profiles | transiciones, no-borrar, CHECK |
| **almacen_facturas_cargos** |  | 14 | 0 | `id_id` → almacen_facturacion_cargos<br>`padre_id` → almacen_facturas<br>`tarifa_id` → almacen_tarifa_tarifario | no-borrar |
| **almacen_inventory_documentos** |  | 34 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → almacen_cliente_facturacion_config<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`wr_id` → almacen_inventory_documentos | transiciones, no-borrar, CHECK |
| **almacen_inventory_documentos_archive** |  | 37 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → almacen_cliente_facturacion_config<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`id_id` → almacen_inventory_documentos_archive<br>`merged_into_doc_id` → almacen_inventory_documentos<br>`original_doc_id` → almacen_inventory_documentos_archive<br>`wr_id` → almacen_inventory_documentos | transiciones, no-borrar, CHECK |
| **almacen_inventory_documentos_archive_archivos** |  | 10 | 0 | `padre_id` → almacen_inventory_documentos_archive | no-borrar |
| **almacen_inventory_documentos_archive_comentarios** |  | 12 | 0 | `padre_id` → almacen_inventory_documentos_archive | no-borrar, CHECK |
| **almacen_inventory_documentos_archivos** |  | 10 | 0 | `padre_id` → almacen_inventory_documentos | no-borrar |
| **almacen_inventory_documentos_comentarios** |  | 14 | 0 | `padre_id` → almacen_inventory_documentos | no-borrar, CHECK |
| **almacen_inventory_doc_bitacoras** |  | 39 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`vuelo_id` → aereo_vuelos_firebase | transiciones, no-borrar, CHECK |
| **almacen_recibos** |  | 80 | 0 | `actualizado_por_id` → usuarios<br>`booked_por_id` → acceso_usuario_roles<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`merged_into_id` → almacen_inventory_documentos | transiciones, no-borrar, CHECK |
| **almacen_skid_entregas** |  | 17 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`origen_actualizado_por_id` → acceso_roles | transiciones, no-borrar |
| **almacen_skid_mensual** |  | 13 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **almacen_tarifa_tarifario** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **av_almacen_recibos** |  | 39 | 0 | `actualizado_por_id` → usuarios<br>`confirmed_por_id` → acceso_roles<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`subido_por_id` → acceso_roles | transiciones, no-borrar |
| **av_almacen_recibos_lineas** |  | 15 | 0 | `padre_id` → av_almacen_recibos | no-borrar |
| **av_armado_ulds** |  | 23 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **av_awb_bitacoras** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **av_config** |  | 9 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **av_config_features** |  | 5 | 0 | `padre_id` → av_config | no-borrar |
| **av_entrega_ordenes** |  | 29 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`seguimiento_id` → transp_entrega_seguimiento | transiciones, no-borrar, CHECK |
| **av_facturacion_clientes** |  | 12 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **av_facturacion_config** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **av_facturacion_config_brackets** |  | 7 | 0 | `padre_id` → av_facturacion_config | no-borrar |
| **av_facturacion_config_contactos** |  | 6 | 0 | `padre_id` → av_facturacion_config | no-borrar |
| **av_facturas** |  | 36 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`vuelo_id` → av_vuelos | transiciones, no-borrar, CHECK |
| **av_facturas_lineas** |  | 10 | 0 | `padre_id` → av_facturas | no-borrar |
| **av_facturas_manual_cargos** |  | 8 | 0 | `padre_id` → av_facturas | no-borrar |
| **av_facturas_vuelos** |  | 9 | 0 | `padre_id` → av_facturas | no-borrar |
| **av_manifiesto_checks** |  | 26 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **av_manifiesto_checks_flagged_keywords** |  | 11 | 0 | `padre_id` → av_manifiesto_checks | no-borrar |
| **av_manual_cargos** |  | 14 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`origen_creado_por_id` → acceso_roles<br>`vuelo_id` → av_vuelos | transiciones, no-borrar |
| **av_mercancia_peligrosa_dictionary** |  | 8 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **av_mercancia_peligrosa_dictionary_keywords** |  | 8 | 0 | `padre_id` → av_mercancia_peligrosa_dictionary | no-borrar |
| **av_pallet_tags** |  | 33 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`duplicate_of_id` → av_pallet_tags<br>`estado_id` → estados<br>`vuelo_id` → av_vuelos | transiciones, no-borrar, CHECK |
| **av_pallet_tags_lineas** |  | 9 | 0 | `padre_id` → av_pallet_tags | no-borrar |
| **av_physical_piezas** |  | 28 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`uld_id` → av_armado_ulds<br>`wr_id` → av_almacen_recibos | transiciones, no-borrar |
| **av_tampa_cargo_facturas** |  | 25 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`origen_creado_por_id` → acceso_roles | transiciones, no-borrar |
| **av_tampa_cargo_factura_lineas** |  | 16 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`factura_id` → av_tampa_cargo_facturas | transiciones, no-borrar |
| **av_vuelos** |  | 30 | 0 | `actualizado_por_id` → usuarios<br>`armado_por_id` → acceso_roles<br>`av_sincronizacion_fuente_id` → kpi_meta<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **av_vuelos_notas** |  | 6 | 0 | `padre_id` → av_vuelos | no-borrar |
| **av_vuelo_awbs** |  | 81 | 0 | `actualizado_por_id` → usuarios<br>`av_sincronizacion_fuente_id` → kpi_meta<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`scr_corregido_por_id` → acceso_roles<br>`vuelo_id` → av_vuelos | transiciones, no-borrar, CHECK |
| **av_vuelo_awbs_doc_extra_archivos** |  | 8 | 0 | `padre_id` → av_vuelo_awbs | no-borrar |
| **av_vuelo_awbs_scr_certificados** |  | 15 | 0 | `id_id` → screening_awb_screenings<br>`padre_id` → av_vuelo_awbs | no-borrar, CHECK |
| **bodega_clientes** |  | 21 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **bodega_clientes_correo_recipients** |  | 6 | 0 | `padre_id` → bodega_clientes | no-borrar |
| **bodega_cliente_tarifa_excepciones** |  | 16 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → bodega_clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`tarifa_id` → bodega_tarifa_tarifario | transiciones, no-borrar |
| **bodega_entrega_ordenes** |  | 38 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → bodega_clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`seguimiento_id` → bodega_entrega_seguimiento | transiciones, no-borrar, CHECK |
| **bodega_entrega_seguimiento** |  | 45 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → bodega_clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **bodega_facturacion_cargos** |  | 37 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → bodega_clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`tarifa_id` → bodega_tarifa_tarifario<br>`wr_id` → almacen_recibos | transiciones, no-borrar |
| **bodega_facturas** |  | 46 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → bodega_clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`resealed_por_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **bodega_facturas_cargos** |  | 13 | 0 | `padre_id` → bodega_facturas | no-borrar |
| **bodega_facturas_change_bitacora** |  | 10 | 0 | `padre_id` → bodega_facturas<br>`por_id` → acceso_roles | no-borrar |
| **bodega_inspeccion_bitacoras** |  | 25 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **bodega_ordenes** |  | 52 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → bodega_clientes<br>`creado_por_id` → usuarios<br>`do_id` → bodega_entrega_ordenes<br>`estado_id` → estados<br>`wr_id` → almacen_recibos | transiciones, no-borrar, CHECK |
| **bodega_ordenes_cargo_lineas** |  | 10 | 0 | `padre_id` → bodega_ordenes | no-borrar |
| **bodega_ordenes_desarmado_awbs** |  | 10 | 0 | `padre_id` → bodega_ordenes | no-borrar |
| **bodega_ordenes_documentos** |  | 10 | 0 | `padre_id` → bodega_ordenes | no-borrar |
| **bodega_ordenes_servicio_items** |  | 23 | 0 | `do_id` → bodega_entrega_ordenes<br>`inspeccion_bitacora_id` → bodega_inspeccion_bitacoras<br>`padre_id` → bodega_ordenes<br>`tarifa_id` → bodega_tarifa_tarifario | no-borrar |
| **bodega_ordenes_transport_servicios** |  | 7 | 0 | `padre_id` → bodega_ordenes<br>`tarifa_id` → bodega_tarifa_tarifario | no-borrar |
| **bodega_ordenes_wr_servicios** |  | 7 | 0 | `padre_id` → bodega_ordenes<br>`tarifa_id` → bodega_tarifa_tarifario | no-borrar |
| **bodega_tarifa_tarifario** |  | 25 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **clientes_firebase** |  | 35 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`registro_principal_id` → clientes | transiciones, no-borrar, CHECK |
| **clientes_firebase_contactos** |  | 6 | 0 | `padre_id` → clientes_firebase | no-borrar |
| **documentos** |  | 15 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **fact_cargos** |  | 55 | 0 | `actualizado_por_id` → usuarios<br>`booking_id` → aereo_bookings_firebase<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`factura_id` → fact_facturas<br>`freight_excepcion_id` → fact_freight_tarifa_excepciones<br>`freight_tarifa_id` → fact_freight_tarifas<br>`minimo_waived_por_id` → acceso_roles<br>`tarifa_ajustado_por_id` → acceso_roles<br>`tarifa_id` → fact_tarifa_tarifario | transiciones, no-borrar, CHECK |
| **fact_cliente_notices** |  | 28 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`origen_actualizado_por_id` → acceso_roles | transiciones, no-borrar |
| **fact_credito_notas** |  | 25 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`factura_id` → fact_facturas | transiciones, no-borrar |
| **fact_facturas** |  | 46 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`facturacion_review_dismissed_por_id` → acceso_roles<br>`origen_creado_por_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **fact_facturas_facturacion_review_details** |  | 9 | 0 | `padre_id` → fact_facturas | no-borrar |
| **fact_facturas_redondeo_flete** |  | 15 | 0 | `padre_id` → fact_facturas<br>`tarifa_manual_por_id` → acceso_roles | no-borrar |
| **fact_freight_tarifas** |  | 21 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`origen_actualizado_por_id` → acceso_roles<br>`origen_creado_por_id` → acceso_roles | transiciones, no-borrar |
| **fact_freight_tarifa_excepciones** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`tarifa_id` → fact_freight_tarifas | transiciones, no-borrar |
| **fact_freight_tarifa_historial** |  | 22 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`excepcion_id` → fact_freight_tarifa_excepciones<br>`por_id` → acceso_roles<br>`por_uid_id` → acceso_usuario_roles | transiciones, no-borrar, CHECK |
| **fact_freight_tarifa_historial_cambios** |  | 7 | 0 | `padre_id` → fact_freight_tarifa_historial | no-borrar |
| **fact_profiles** |  | 23 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **fact_profiles_automatico_cargos** |  | 12 | 0 | `padre_id` → fact_profiles | no-borrar |
| **fact_tarifa_cierre** |  | 22 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`por_id` → acceso_roles<br>`vuelo_id` → aereo_vuelos_firebase | transiciones, no-borrar |
| **fact_tarifa_cliente_excepciones** |  | 20 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **fact_tarifa_tarifario** |  | 20 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **integ_airfreight_iac_config** |  | 118 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`origen_actualizado_por_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **integ_airfreight_iac_config_aerolinea_accounts** |  | 12 | 0 | `padre_id` → integ_airfreight_iac_config | no-borrar |
| **integ_airfreight_iac_config_authorized_reps** |  | 8 | 0 | `padre_id` → integ_airfreight_iac_config | no-borrar |
| **integ_hoja_sincronizacion_alertas** |  | 20 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **integ_hoja_sincronizacion_alertas_diffs** |  | 9 | 0 | `padre_id` → integ_hoja_sincronizacion_alertas | no-borrar |
| **integ_hoja_sincronizacion_configs** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **integ_hoja_sincronizacion_corridas** |  | 44 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **integ_hoja_sincronizacion_corridas_escrituras** |  | 13 | 0 | `padre_id` → integ_hoja_sincronizacion_corridas | no-borrar |
| **integ_hoja_sincronizacion_corridas_tab_col_maps** |  | 6 | 0 | `padre_id` → integ_hoja_sincronizacion_corridas | no-borrar, CHECK |
| **integ_hoja_sincronizacion_global** |  | 13 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **integ_hoja_sincronizacion_instantaneas** |  | 14 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **integ_hoja_sincronizacion_pedidos** |  | 17 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **integ_hoja_sincronizacion_prueba_corridas** |  | 17 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **integ_hoja_sincronizacion_prueba_corridas_16n8ce** |  | 16 | 0 | `cliente_id` → integ_hoja_sincronizacion_configs<br>`padre_id` → integ_hoja_sincronizacion_prueba_corridas | no-borrar, CHECK |
| **integ_hoja_sincronizacion_prueba_corridas_avisos** |  | 10 | 0 | `padre_id` → integ_hoja_sincronizacion_prueba_corridas | no-borrar |
| **integ_hoja_sincronizacion_prueba_corridas_issues** |  | 10 | 0 | `padre_id` → integ_hoja_sincronizacion_prueba_corridas | no-borrar, CHECK |
| **integ_hoja_sincronizacion_prueba_corridas_k1l9s8** |  | 11 | 0 | `padre_id` → integ_hoja_sincronizacion_prueba_corridas | no-borrar |
| **integ_hoja_sincronizacion_vuelo_auditoria** |  | 25 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **integ_iac_config** |  | 118 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **integ_seguimiento_config** |  | 12 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **integ_seguimiento_config_ultimo_corrida_debug** |  | 14 | 0 | `padre_id` → integ_seguimiento_config | no-borrar |
| **integ_seguimiento_config_ultimo_corrida_errores** |  | 6 | 0 | `padre_id` → integ_seguimiento_config | no-borrar |
| **integ_transport_hoja_alertas** |  | 13 | 0 | `actualizado_por_id` → usuarios<br>`called_por_id` → acceso_roles<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **integ_transport_hoja_config** |  | 15 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **integ_transport_hoja_corridas** |  | 47 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **integ_transport_hoja_global** |  | 14 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **integ_workspace_sincronizacion_corridas** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`impersonando_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **kpi_costos_cargos** |  | 19 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`linea_id` → kpi_costos_lineas | transiciones, no-borrar |
| **kpi_costos_dia** |  | 52 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **kpi_costos_dia_manual** |  | 10 | 0 | `cargo_id` → kpi_costos_cargos<br>`linea_id` → kpi_costos_lineas<br>`padre_id` → kpi_costos_dia | no-borrar |
| **kpi_costos_lineas** |  | 14 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **kpi_costos_pedidos** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **kpi_guias** |  | 29 | 0 | `actualizado_por_id` → usuarios<br>`booking_id` → aereo_bookings_firebase<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`fila_id` → kpi_guias<br>`vuelo_id` → aereo_vuelos_firebase | transiciones, no-borrar |
| **kpi_hechos_recepcion** |  | 13 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **kpi_meta** |  | 20 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **kpi_metas** |  | 19 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **kpi_pedidos** |  | 20 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **mant_agente_estado** |  | 20 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **mant_almacen_reassign_bitacora** |  | 17 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **mant_crosscheck_informes** |  | 20 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **mant_crosscheck_informes_facturacion_no_factura** |  | 16 | 0 | `padre_id` → mant_crosscheck_informes | no-borrar |
| **mant_crosscheck_informes_no_facturacion** |  | 16 | 0 | `padre_id` → mant_crosscheck_informes | no-borrar |
| **mant_crosscheck_informes_vuelo_mismatches** |  | 9 | 0 | `invoiceid_id` → fact_facturas<br>`padre_id` → mant_crosscheck_informes | no-borrar |
| **mant_deletion_bitacora** |  | 34 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`por_id` → acceso_roles<br>`vuelo_id` → aereo_vuelos_firebase | transiciones, no-borrar, CHECK |
| **mant_deletion_bitacora_cargos** |  | 12 | 0 | `padre_id` → mant_deletion_bitacora | no-borrar |
| **mant_deletion_bitacora_no_tocados_por_est_qm8zam** |  | 7 | 0 | `id_id` → bodega_facturacion_cargos<br>`padre_id` → mant_deletion_bitacora | no-borrar |
| **mant_metricas_diario** |  | 12 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **mant_metricas_diario_metricas** |  | 7 | 0 | `padre_id` → mant_metricas_diario | no-borrar |
| **mant_respaldo_documentos** |  | 20 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → integ_hoja_sincronizacion_configs<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`tomado_por_id` → acceso_roles | transiciones, no-borrar |
| **mant_respaldo_documentos_destinos** |  | 8 | 0 | `padre_id` → mant_respaldo_documentos | no-borrar |
| **mant_respaldo_documentos_guias** |  | 8 | 0 | `padre_id` → mant_respaldo_documentos | no-borrar, CHECK |
| **mant_respaldo_express_linea** |  | 25 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **mant_uld_returns_correccion_bitacora** |  | 16 | 0 | `actualizado_por_id` → usuarios<br>`called_por_id` → acceso_roles<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **mant_uld_returns_correccion_bitacora_detalle** |  | 9 | 0 | `id_id` → uld_returns<br>`padre_id` → mant_uld_returns_correccion_bitacora | no-borrar, CHECK |
| **mant_uld_returns_correccion_bitacora_fren_1nmhwl** |  | 9 | 0 | `id_id` → uld_returns<br>`padre_id` → mant_uld_returns_correccion_bitacora | no-borrar |
| **mant_uld_returns_subido_en_bitacora** |  | 15 | 0 | `actualizado_por_id` → usuarios<br>`called_por_id` → acceso_roles<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **mant_uld_returns_subido_en_bitacora_fecha_11ca6p** |  | 8 | 0 | `id_id` → uld_returns<br>`padre_id` → mant_uld_returns_subido_en_bitacora | no-borrar |
| **otros_sub_lineas** |  | 21 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **otros_sub_sku_lineas** |  | 16 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **personal_acciones** |  | 33 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`fichaje_id` → personal_fichajes<br>`jefe_id` → acceso_usuario_roles<br>`pallet_id` → personal_pallet_valor<br>`por_uid_id` → acceso_usuario_roles<br>`uld_id` → personal_pallet_valor | transiciones, no-borrar |
| **personal_aparatos** |  | 16 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **personal_bitacora** |  | 51 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`fichaje_id` → personal_fichajes<br>`pallet_id` → personal_pallet_valor<br>`pendiente_id` → personal_fichajes<br>`reuso_de_id` → personal_pallet_valor<br>`uld_id` → personal_pallet_valor | transiciones, no-borrar, CHECK |
| **personal_config** |  | 28 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`origen_actualizado_por_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **personal_config_categorias** |  | 8 | 0 | `padre_id` → personal_config | no-borrar |
| **personal_config_posiciones** |  | 8 | 0 | `padre_id` → personal_config | no-borrar |
| **personal_config_tipos** |  | 6 | 0 | `padre_id` → personal_config | no-borrar |
| **personal_fichajes** |  | 27 | 0 | `actualizado_por_id` → usuarios<br>`aparato_id` → personal_aparatos<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`jefe_id` → acceso_usuario_roles<br>`pendiente_id` → personal_fichajes | transiciones, no-borrar |
| **personal_fichajes_correcciones** |  | 11 | 0 | `padre_id` → personal_fichajes<br>`por_uid_id` → acceso_usuario_roles | no-borrar |
| **personal_intentos** |  | 12 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **personal_pallets** |  | 30 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`jefe_id` → acceso_usuario_roles<br>`reuso_de_id` → personal_pallet_valor<br>`uld_id` → personal_pallet_valor | transiciones, no-borrar, CHECK |
| **personal_pallets_correcciones** |  | 11 | 0 | `padre_id` → personal_pallets<br>`por_uid_id` → acceso_usuario_roles | no-borrar |
| **personal_pallet_valor** |  | 13 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`jefe_id` → acceso_usuario_roles<br>`uld_id` → personal_pallet_valor | transiciones, no-borrar |
| **personal_pendientes** |  | 25 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`entrada_id` → personal_fichajes<br>`estado_id` → estados<br>`jefe_id` → acceso_usuario_roles<br>`resuelto_por_uid_id` → acceso_usuario_roles<br>`salida_id` → personal_fichajes | transiciones, no-borrar |
| **personal_productividad_semanas** |  | 14 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`liquidada_por_uid_id` → acceso_usuario_roles | transiciones, no-borrar |
| **personal_productividad_semanas_emisiones** |  | 9 | 0 | `padre_id` → personal_productividad_semanas<br>`por_uid_id` → acceso_usuario_roles | no-borrar |
| **personal_productividad_semanas_filas** |  | 17 | 0 | `padre_id` → personal_productividad_semanas | no-borrar, CHECK |
| **personal_quincenas** |  | 15 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`liquidada_por_uid_id` → acceso_usuario_roles | transiciones, no-borrar, CHECK |
| **personal_quincenas_emisiones** |  | 9 | 0 | `padre_id` → personal_quincenas<br>`por_uid_id` → acceso_usuario_roles | no-borrar |
| **personal_quincenas_filas** |  | 16 | 0 | `padre_id` → personal_quincenas | no-borrar, CHECK |
| **screening_ajustes** |  | 28 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`lock_corrida_id` → screening_awb_screening_corridas<br>`ultimo_corrida_id` → screening_awb_screening_corridas | transiciones, no-borrar, CHECK |
| **screening_ajustes_screening_settings** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **screening_alertas** |  | 34 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`gmail_mensaje_id` → screening_correos<br>`gmail_thread_id` → screening_correos<br>`screening_id` → screening_awb_screenings | transiciones, no-borrar, CHECK |
| **screening_alertas_certificado_pdfs** |  | 7 | 0 | `padre_id` → screening_alertas | no-borrar |
| **screening_alertas_options** |  | 9 | 0 | `padre_id` → screening_alertas | no-borrar, CHECK |
| **screening_awb_screenings** |  | 44 | 0 | `actualizado_por_id` → usuarios<br>`alerta_id` → screening_awb_screenings<br>`corrida_id` → screening_awb_screening_corridas<br>`creado_por_id` → usuarios<br>`duplicate_of_id` → screening_awb_screenings<br>`estado_id` → estados<br>`gmail_mensaje_id` → screening_correos<br>`manual_entry_id` → screening_awb_screening_manual<br>`subido_por_id` → acceso_roles<br>`upload_id` → screening_awb_screening_uploads | transiciones, no-borrar, CHECK |
| **screening_awb_screenings_certificado_pdfs** |  | 7 | 0 | `padre_id` → screening_awb_screenings | no-borrar |
| **screening_awb_screening_corridas** |  | 31 | 0 | `actualizado_por_id` → usuarios<br>`corrida_id` → screening_awb_screening_corridas<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **screening_awb_screening_corridas_details** |  | 21 | 0 | `duplicate_of_id` → screening_awb_screenings<br>`id_id` → screening_awb_screenings<br>`padre_id` → screening_awb_screening_corridas | no-borrar, CHECK |
| **screening_awb_screening_disparadores** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **screening_awb_screening_docs** |  | 9 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **screening_awb_screening_docs_archivos** |  | 12 | 0 | `padre_id` → screening_awb_screening_docs | no-borrar |
| **screening_awb_screening_manual** |  | 21 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`screening_id` → screening_awb_screenings | transiciones, no-borrar |
| **screening_awb_screening_uploads** |  | 34 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **screening_awb_screening_uploads_lineas** |  | 16 | 0 | `duplicate_of_id` → screening_awb_screenings<br>`padre_id` → screening_awb_screening_uploads | no-borrar, CHECK |
| **screening_certificados** |  | 34 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`vuelo_id` → av_vuelos | transiciones, no-borrar, CHECK |
| **screening_certificados_uld_lineas** |  | 11 | 0 | `padre_id` → screening_certificados | no-borrar |
| **screening_correos** |  | 25 | 0 | `actualizado_por_id` → usuarios<br>`corrida_id` → screening_awb_screening_corridas<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`gmail_mensaje_id` → screening_correos | transiciones, no-borrar |
| **screening_correos_certificado_pdfs** |  | 7 | 0 | `padre_id` → screening_correos | no-borrar |
| **screening_disparadores** |  | 24 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **screening_dryrun** |  | 17 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **screening_dryrun_diag** |  | 12 | 0 | `padre_id` → screening_dryrun | no-borrar |
| **screening_dryrun_escrituras** |  | 7 | 0 | `padre_id` → screening_dryrun | no-borrar, CHECK |
| **screening_events** |  | 27 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **screening_k9_config** |  | 23 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`origen_actualizado_por_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **screening_k9_config_historial_tarifas** |  | 9 | 0 | `padre_id` → screening_k9_config | no-borrar |
| **screening_k9_config_preset** |  | 6 | 0 | `padre_id` → screening_k9_config | no-borrar |
| **screening_k9_dias** |  | 21 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`envio_envio_id` → screening_k9_envios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **screening_k9_dias_bloques** |  | 11 | 0 | `padre_id` → screening_k9_dias | no-borrar |
| **screening_k9_dias_cambios_enviados** |  | 10 | 0 | `envio_id` → screening_k9_envios<br>`padre_id` → screening_k9_dias | no-borrar, CHECK |
| **screening_k9_dias_correcciones** |  | 9 | 0 | `padre_id` → screening_k9_dias | no-borrar |
| **screening_k9_dias_plan** |  | 6 | 0 | `padre_id` → screening_k9_dias | no-borrar |
| **screening_k9_dias_ultimo_enviado** |  | 6 | 0 | `padre_id` → screening_k9_dias | no-borrar |
| **screening_k9_dias_ultimo_enviado_bloques** |  | 11 | 0 | `padre_id` → screening_k9_dias | no-borrar |
| **screening_k9_envios** |  | 20 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **screening_k9_facturas** |  | 43 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`duplicada_de_id` → screening_k9_facturas<br>`espera_correccion_por_id` → acceso_roles<br>`estado_id` → estados<br>`revisada_por_id` → acceso_roles<br>`subida_por_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **screening_k9_facturas_lineas** |  | 14 | 0 | `padre_id` → screening_k9_facturas | no-borrar, CHECK |
| **transp_chofer_cola** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`proveedor_id` → transp_proveedores_vendors | transiciones, no-borrar |
| **transp_config** |  | 10 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **transp_entrega_ordenes** |  | 31 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **transp_entrega_ordenes_awb_entries** |  | 23 | 0 | `booking_id` → aereo_bookings_firebase<br>`cliente_id` → clientes_firebase<br>`padre_id` → transp_entrega_ordenes | no-borrar, CHECK |
| **transp_entrega_seguimiento** |  | 36 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`proveedor_id` → transp_proveedores_vendors | transiciones, no-borrar, CHECK |
| **transp_facturas** |  | 48 | 0 | `actualizado_por_id` → usuarios<br>`aplica_a_id` → transp_facturas<br>`creado_por_id` → usuarios<br>`duplicada_de_id` → transp_facturas<br>`espera_correccion_por_id` → acceso_roles<br>`estado_id` → estados<br>`fecha_corregida_por_id` → acceso_roles<br>`reemplazada_por_id` → transp_facturas<br>`reemplaza_a_id` → transp_facturas<br>`revisada_por_id` → acceso_roles<br>`subida_por_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **transp_facturas_lineas** |  | 18 | 0 | `padre_id` → transp_facturas | no-borrar, CHECK |
| **transp_hechos_entrega** |  | 32 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`do_numero_id` → transp_hechos_entrega<br>`estado_id` → estados<br>`id_id` → transp_hechos_entrega<br>`tarifa_id` → transp_tarifas | transiciones, no-borrar |
| **transp_hechos_recogida** |  | 29 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`id_id` → aereo_recepciones_firebase<br>`tarifa_id` → transp_tarifas | transiciones, no-borrar |
| **transp_horarios** |  | 32 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **transp_kpi_dia** |  | 78 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`semana_cot_tarifa_id` → transp_tarifas | transiciones, no-borrar, CHECK |
| **transp_meta** |  | 16 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **transp_pedidos** |  | 21 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`por_id` → acceso_roles<br>`resultado_por_id` → acceso_roles | transiciones, no-borrar |
| **transp_proveedores** |  | 11 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **transp_proveedores_vendors** |  | 11 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **transp_proveedor_handling_exclusiones** |  | 13 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`origen_creado_por_id` → acceso_roles | transiciones, no-borrar |
| **transp_proveedor_usuarios** |  | 13 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`proveedor_id` → transp_proveedores_vendors<br>`uid_id` → acceso_usuario_roles | transiciones, no-borrar |
| **transp_tarifas** |  | 14 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **transp_ts_config** |  | 19 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`origen_actualizado_por_id` → acceso_roles | transiciones, no-borrar, CHECK |
| **transp_ts_dias** |  | 15 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **transp_ts_dias_cambios_enviados** |  | 11 | 0 | `envio_id` → transp_ts_envios<br>`padre_id` → transp_ts_dias<br>`por_id` → acceso_roles | no-borrar, CHECK |
| **transp_ts_dias_camiones** |  | 9 | 0 | `padre_id` → transp_ts_dias | no-borrar |
| **transp_ts_dias_llegadas** |  | 21 | 0 | `anulada_por_id` → acceso_roles<br>`padre_id` → transp_ts_dias<br>`por_id` → acceso_roles | no-borrar |
| **transp_ts_dias_plan** |  | 7 | 0 | `padre_id` → transp_ts_dias | no-borrar |
| **transp_ts_dias_ultimo_enviado** |  | 7 | 0 | `padre_id` → transp_ts_dias | no-borrar |
| **transp_ts_envios** |  | 18 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **transp_ts_envios_correos** |  | 7 | 0 | `padre_id` → transp_ts_envios | no-borrar, CHECK |
| **transp_ts_llegadas** |  | 24 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`por_id` → acceso_roles | transiciones, no-borrar |
| **transp_ts_publico** |  | 9 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **uld_armado_ulds** |  | 32 | 0 | `actualizado_por_id` → usuarios<br>`av_fuente_vuelo_id` → av_vuelos<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **uld_armado_ulds_av_lineas** |  | 7 | 0 | `padre_id` → uld_armado_ulds | no-borrar |
| **uld_kpi_posiciones** |  | 26 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes_firebase<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`uld_id` → uld_armado_ulds<br>`vuelo_id` → aereo_vuelos_firebase | transiciones, no-borrar |
| **uld_kpi_posiciones_guias** |  | 7 | 0 | `padre_id` → uld_kpi_posiciones | no-borrar |
| **uld_manual_entries** |  | 13 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **uld_returns** |  | 30 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`declared_total_origen_por_id` → acceso_roles<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **uld_return_documentos** |  | 21 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **uld_tipos** |  | 14 | 0 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |

## 2. Diagrama de relaciones

Se omiten las flechas hacia `estados` (las tienen todas las tablas con `estado_id`) y hacia `usuarios` de las bitácoras, para que se lea.

```mermaid
erDiagram
    usuarios ||--o{ acceso_api_auditoria_bitacora : "actualizado_por_id"
    aereo_bookings_firebase ||--o{ acceso_api_auditoria_bitacora : "booking_id"
    integ_hoja_sincronizacion_configs ||--o{ acceso_api_auditoria_bitacora : "cliente_id"
    usuarios ||--o{ acceso_api_auditoria_bitacora : "creado_por_id"
    transp_proveedores_vendors ||--o{ acceso_api_auditoria_bitacora : "proveedor_id"
    aereo_vuelos_firebase ||--o{ acceso_api_auditoria_bitacora : "vuelo_id"
    usuarios ||--o{ acceso_config : "actualizado_por_id"
    usuarios ||--o{ acceso_config : "creado_por_id"
    acceso_roles ||--o{ acceso_config : "impersonar_id"
    acceso_roles ||--o{ acceso_config : "origen_actualizado_por_id"
    acceso_config ||--o{ acceso_config_interno_recipients : "padre_id"
    acceso_config ||--o{ acceso_config_mcl_cc_recipients : "padre_id"
    usuarios ||--o{ acceso_mcl_usuario_actions : "actualizado_por_id"
    usuarios ||--o{ acceso_mcl_usuario_actions : "creado_por_id"
    acceso_usuario_roles ||--o{ acceso_mcl_usuario_actions : "solicitado_por_id"
    usuarios ||--o{ acceso_roles : "actualizado_por_id"
    usuarios ||--o{ acceso_roles : "creado_por_id"
    usuarios ||--o{ acceso_usuario_roles : "actualizado_por_id"
    usuarios ||--o{ acceso_usuario_roles : "creado_por_id"
    usuarios ||--o{ aereo_awb_almacen_notas : "actualizado_por_id"
    aereo_awb_almacen_notas ||--o{ aereo_awb_almacen_notas : "awb_id"
    usuarios ||--o{ aereo_awb_almacen_notas : "creado_por_id"
    acceso_roles ||--o{ aereo_awb_almacen_notas : "forzado_por_id"
    aereo_awb_almacen_notas ||--o{ aereo_awb_almacen_notas_historial : "padre_id"
    acceso_roles ||--o{ aereo_awb_almacen_notas_historial : "por_id"
    usuarios ||--o{ aereo_awb_entrega_estado : "actualizado_por_id"
    aereo_awb_entrega_estado ||--o{ aereo_awb_entrega_estado : "awb_id"
    usuarios ||--o{ aereo_awb_entrega_estado : "creado_por_id"
    aereo_awb_entrega_estado ||--o{ aereo_awb_entrega_estado_historial : "padre_id"
    usuarios ||--o{ aereo_bookings : "actualizado_por_id"
    clientes ||--o{ aereo_bookings : "cliente_id"
    usuarios ||--o{ aereo_bookings : "creado_por_id"
    aereo_tipos_booking ||--o{ aereo_bookings : "tipo_booking_id"
    aereo_vuelos ||--o{ aereo_bookings : "vuelo_id"
    usuarios ||--o{ aereo_bookings_firebase : "actualizado_por_id"
    clientes_firebase ||--o{ aereo_bookings_firebase : "cliente_id"
    usuarios ||--o{ aereo_bookings_firebase : "creado_por_id"
    aereo_bookings ||--o{ aereo_bookings_firebase : "registro_principal_id"
    acceso_roles ||--o{ aereo_bookings_firebase : "released_por_id"
    aereo_bookings_firebase ||--o{ aereo_bookings_firebase_auditoria_bitacora : "padre_id"
    aereo_bookings_firebase ||--o{ aereo_bookings_firebase_change_bitacora : "padre_id"
    aereo_bookings_firebase ||--o{ aereo_bookings_firebase_cut_pallets : "padre_id"
    usuarios ||--o{ aereo_bultos : "actualizado_por_id"
    usuarios ||--o{ aereo_bultos : "creado_por_id"
    aereo_recepciones ||--o{ aereo_bultos : "recepcion_id"
    usuarios ||--o{ aereo_bultos_firebase : "actualizado_por_id"
    acceso_roles ||--o{ aereo_bultos_firebase : "awb_corregida_por_id"
    usuarios ||--o{ aereo_bultos_firebase : "creado_por_id"
    aereo_bultos ||--o{ aereo_bultos_firebase : "registro_principal_id"
    uld_armado_ulds ||--o{ aereo_bultos_firebase : "uld_id"
    usuarios ||--o{ aereo_clientes_config : "actualizado_por_id"
    clientes ||--o{ aereo_clientes_config : "cliente_id"
    usuarios ||--o{ aereo_clientes_config : "creado_por_id"
    aereo_tipos_booking ||--o{ aereo_clientes_config : "tipo_booking_defecto_id"
    usuarios ||--o{ aereo_destinos : "actualizado_por_id"
    usuarios ||--o{ aereo_destinos : "creado_por_id"
    usuarios ||--o{ aereo_embarcadores_consignatarios : "actualizado_por_id"
    usuarios ||--o{ aereo_embarcadores_consignatarios : "creado_por_id"
    usuarios ||--o{ aereo_guias : "actualizado_por_id"
    aereo_bookings ||--o{ aereo_guias : "booking_id"
    usuarios ||--o{ aereo_guias : "creado_por_id"
    usuarios ||--o{ aereo_holds : "actualizado_por_id"
    usuarios ||--o{ aereo_holds : "creado_por_id"
    aereo_guias ||--o{ aereo_holds : "guia_id"
    usuarios ||--o{ aereo_holds : "instruccion_por_id"
    usuarios ||--o{ aereo_holds_firebase : "actualizado_por_id"
    clientes_firebase ||--o{ aereo_holds_firebase : "cliente_id"
    usuarios ||--o{ aereo_holds_firebase : "creado_por_id"
    acceso_roles ||--o{ aereo_holds_firebase : "instruction_por_id"
    aereo_holds ||--o{ aereo_holds_firebase : "registro_principal_id"
    usuarios ||--o{ aereo_inv_af_guias : "actualizado_por_id"
    av_vuelos ||--o{ aereo_inv_af_guias : "av_vuelo_id"
    aereo_bookings_firebase ||--o{ aereo_inv_af_guias : "booking_id"
    clientes_firebase ||--o{ aereo_inv_af_guias : "cliente_id"
    usuarios ||--o{ aereo_inv_af_guias : "creado_por_id"
    aereo_vuelos_firebase ||--o{ aereo_inv_af_guias : "vuelo_id"
    usuarios ||--o{ aereo_inv_guias : "actualizado_por_id"
    aereo_vuelos_firebase ||--o{ aereo_inv_guias : "af_vuelo_id"
    av_vuelo_awbs ||--o{ aereo_inv_guias : "av_awb_id"
    usuarios ||--o{ aereo_inv_guias : "creado_por_id"
    av_vuelos ||--o{ aereo_inv_guias : "vuelo_id"
    usuarios ||--o{ aereo_manifiestos : "actualizado_por_id"
    aereo_manifiestos ||--o{ aereo_manifiestos : "awb_normalized_id"
    integ_hoja_sincronizacion_configs ||--o{ aereo_manifiestos : "cliente_id"
    usuarios ||--o{ aereo_manifiestos : "creado_por_id"
    aereo_manifiestos ||--o{ aereo_manifiestos_bolsas : "padre_id"
    usuarios ||--o{ aereo_planes : "actualizado_por_id"
    usuarios ||--o{ aereo_planes : "creado_por_id"
    usuarios ||--o{ aereo_recepciones : "actualizado_por_id"
    usuarios ||--o{ aereo_recepciones : "creado_por_id"
    aereo_guias ||--o{ aereo_recepciones : "guia_id"
    aereo_tipos_carga ||--o{ aereo_recepciones : "tipo_carga_id"
    usuarios ||--o{ aereo_recepciones_firebase : "actualizado_por_id"
    aereo_recepciones_firebase ||--o{ aereo_recepciones_firebase : "creada_desde_split_de_id"
    usuarios ||--o{ aereo_recepciones_firebase : "creado_por_id"
    aereo_recepciones ||--o{ aereo_recepciones_firebase : "registro_principal_id"
    usuarios ||--o{ aereo_retiro_ordenes : "actualizado_por_id"
    usuarios ||--o{ aereo_retiro_ordenes : "creado_por_id"
    aereo_retiro_ordenes ||--o{ aereo_retiro_ordenes_lineas : "padre_id"
    usuarios ||--o{ aereo_retiro_vocab : "actualizado_por_id"
    usuarios ||--o{ aereo_retiro_vocab : "creado_por_id"
    aereo_retiro_vocab ||--o{ aereo_retiro_vocab : "normalizado_id"
    acceso_roles ||--o{ aereo_retiro_vocab : "revisado_por_id"
    usuarios ||--o{ aereo_splits : "actualizado_por_id"
    usuarios ||--o{ aereo_splits : "creado_por_id"
    aereo_manifiestos ||--o{ aereo_splits : "manifiesto_id"
    usuarios ||--o{ aereo_split_escaneos : "actualizado_por_id"
    usuarios ||--o{ aereo_split_escaneos : "creado_por_id"
    aereo_manifiestos ||--o{ aereo_split_escaneos : "split_id"
    usuarios ||--o{ aereo_tipos_booking : "actualizado_por_id"
    usuarios ||--o{ aereo_tipos_booking : "creado_por_id"
    usuarios ||--o{ aereo_tipos_carga : "actualizado_por_id"
    usuarios ||--o{ aereo_tipos_carga : "creado_por_id"
    usuarios ||--o{ aereo_vuelos : "actualizado_por_id"
    aerolineas ||--o{ aereo_vuelos : "aerolinea_id"
    usuarios ||--o{ aereo_vuelos : "creado_por_id"
    aeropuertos ||--o{ aereo_vuelos : "destino_aeropuerto_id"
    aeropuertos ||--o{ aereo_vuelos : "origen_aeropuerto_id"
    usuarios ||--o{ aereo_vuelos_firebase : "actualizado_por_id"
    usuarios ||--o{ aereo_vuelos_firebase : "creado_por_id"
    aereo_vuelos ||--o{ aereo_vuelos_firebase : "registro_principal_id"
    clientes_firebase ||--o{ aereo_vuelos_firebase_clientes : "id_id"
    aereo_vuelos_firebase ||--o{ aereo_vuelos_firebase_clientes : "padre_id"
    aereo_vuelos_firebase ||--o{ aereo_vuelos_firebase_doc_distribucion_archivos : "padre_id"
    aereo_vuelos_firebase ||--o{ aereo_vuelos_firebase_doc_do_tsa_archivos : "padre_id"
    aereo_vuelos_firebase ||--o{ aereo_vuelos_firebase_doc_import_awb_archivos : "padre_id"
    aereo_vuelos_firebase ||--o{ aereo_vuelos_firebase_doc_manifesto_archivos : "padre_id"
    aereo_vuelos_firebase ||--o{ aereo_vuelos_firebase_vuelo_editado_de : "padre_id"
    usuarios ||--o{ aerolineas : "actualizado_por_id"
    usuarios ||--o{ aerolineas : "creado_por_id"
    usuarios ||--o{ aeropuertos : "actualizado_por_id"
    usuarios ||--o{ aeropuertos : "creado_por_id"
    usuarios ||--o{ almacen_almacenaje_alertas : "actualizado_por_id"
    almacen_cliente_facturacion_config ||--o{ almacen_almacenaje_alertas : "cliente_id"
    usuarios ||--o{ almacen_almacenaje_alertas : "creado_por_id"
    almacen_inventory_documentos ||--o{ almacen_almacenaje_alertas : "wr_id"
    usuarios ||--o{ almacen_almacenaje_alerta_corridas : "actualizado_por_id"
    usuarios ||--o{ almacen_almacenaje_alerta_corridas : "creado_por_id"
    acceso_roles ||--o{ almacen_almacenaje_alerta_corridas : "requested_por_correo_id"
    usuarios ||--o{ almacen_clientes : "actualizado_por_id"
    usuarios ||--o{ almacen_clientes : "creado_por_id"
    almacen_clientes ||--o{ almacen_clientes_consignatarios : "padre_id"
    almacen_clientes ||--o{ almacen_clientes_correo_recipients : "padre_id"
    almacen_clientes ||--o{ almacen_clientes_embarcadores : "padre_id"
    usuarios ||--o{ almacen_cliente_facturacion_config : "actualizado_por_id"
    usuarios ||--o{ almacen_cliente_facturacion_config : "creado_por_id"
    usuarios ||--o{ almacen_cliente_facturacion_tarifas : "actualizado_por_id"
    almacen_cliente_facturacion_config ||--o{ almacen_cliente_facturacion_tarifas : "cliente_id"
    usuarios ||--o{ almacen_cliente_facturacion_tarifas : "creado_por_id"
    almacen_tarifa_tarifario ||--o{ almacen_cliente_facturacion_tarifas : "tarifa_id"
    usuarios ||--o{ almacen_consignatarios : "actualizado_por_id"
    usuarios ||--o{ almacen_consignatarios : "creado_por_id"
    usuarios ||--o{ almacen_despachos : "actualizado_por_id"
    usuarios ||--o{ almacen_despachos : "creado_por_id"
    almacen_facturas ||--o{ almacen_despachos : "factura_id"
    almacen_despachos ||--o{ almacen_despachos_corrections : "padre_id"
    almacen_despachos ||--o{ almacen_despachos_linea_allocations : "padre_id"
    almacen_inventory_documentos ||--o{ almacen_despachos_linea_allocations : "wr_id"
    almacen_despachos ||--o{ almacen_despachos_return_events : "padre_id"
    usuarios ||--o{ almacen_despacho_loaded_piezas : "actualizado_por_id"
    almacen_despacho_loaded_piezas ||--o{ almacen_despacho_loaded_piezas : "codigo_barras_id"
    usuarios ||--o{ almacen_despacho_loaded_piezas : "creado_por_id"
    almacen_despachos ||--o{ almacen_despacho_loaded_piezas : "despacho_id"
    almacen_inventory_documentos ||--o{ almacen_despacho_loaded_piezas : "wr_id"
    otros_sub_lineas ||--o{ almacen_despacho_loaded_piezas : "wr_linea_id"
    usuarios ||--o{ almacen_facturacion_cargos : "actualizado_por_id"
    almacen_clientes ||--o{ almacen_facturacion_cargos : "cliente_id"
    usuarios ||--o{ almacen_facturacion_cargos : "creado_por_id"
    almacen_facturas ||--o{ almacen_facturacion_cargos : "factura_id"
    almacen_tarifa_tarifario ||--o{ almacen_facturacion_cargos : "tarifa_id"
    usuarios ||--o{ almacen_facturacion_profiles : "actualizado_por_id"
    almacen_clientes ||--o{ almacen_facturacion_profiles : "cliente_id"
    usuarios ||--o{ almacen_facturacion_profiles : "creado_por_id"
    almacen_facturacion_profiles ||--o{ almacen_facturacion_profiles_contactos : "padre_id"
    usuarios ||--o{ almacen_facturas : "actualizado_por_id"
    almacen_clientes ||--o{ almacen_facturas : "cliente_id"
    usuarios ||--o{ almacen_facturas : "creado_por_id"
    almacen_despachos ||--o{ almacen_facturas : "despacho_id"
    acceso_roles ||--o{ almacen_facturas : "origen_creado_por_id"
    almacen_facturacion_profiles ||--o{ almacen_facturas : "profile_id"
    almacen_facturacion_cargos ||--o{ almacen_facturas_cargos : "id_id"
    almacen_facturas ||--o{ almacen_facturas_cargos : "padre_id"
    almacen_tarifa_tarifario ||--o{ almacen_facturas_cargos : "tarifa_id"
    usuarios ||--o{ almacen_inventory_documentos : "actualizado_por_id"
    almacen_cliente_facturacion_config ||--o{ almacen_inventory_documentos : "cliente_id"
    usuarios ||--o{ almacen_inventory_documentos : "creado_por_id"
    almacen_inventory_documentos ||--o{ almacen_inventory_documentos : "wr_id"
    usuarios ||--o{ almacen_inventory_documentos_archive : "actualizado_por_id"
    almacen_cliente_facturacion_config ||--o{ almacen_inventory_documentos_archive : "cliente_id"
    usuarios ||--o{ almacen_inventory_documentos_archive : "creado_por_id"
    almacen_inventory_documentos_archive ||--o{ almacen_inventory_documentos_archive : "id_id"
    almacen_inventory_documentos ||--o{ almacen_inventory_documentos_archive : "merged_into_doc_id"
    almacen_inventory_documentos_archive ||--o{ almacen_inventory_documentos_archive : "original_doc_id"
    almacen_inventory_documentos ||--o{ almacen_inventory_documentos_archive : "wr_id"
    almacen_inventory_documentos_archive ||--o{ almacen_inventory_documentos_archive_archivos : "padre_id"
    almacen_inventory_documentos_archive ||--o{ almacen_inventory_documentos_archive_comentarios : "padre_id"
    almacen_inventory_documentos ||--o{ almacen_inventory_documentos_archivos : "padre_id"
    almacen_inventory_documentos ||--o{ almacen_inventory_documentos_comentarios : "padre_id"
    usuarios ||--o{ almacen_inventory_doc_bitacoras : "actualizado_por_id"
    usuarios ||--o{ almacen_inventory_doc_bitacoras : "creado_por_id"
    aereo_vuelos_firebase ||--o{ almacen_inventory_doc_bitacoras : "vuelo_id"
    usuarios ||--o{ almacen_recibos : "actualizado_por_id"
    acceso_usuario_roles ||--o{ almacen_recibos : "booked_por_id"
    usuarios ||--o{ almacen_recibos : "creado_por_id"
    almacen_inventory_documentos ||--o{ almacen_recibos : "merged_into_id"
    usuarios ||--o{ almacen_skid_entregas : "actualizado_por_id"
    clientes_firebase ||--o{ almacen_skid_entregas : "cliente_id"
    usuarios ||--o{ almacen_skid_entregas : "creado_por_id"
    acceso_roles ||--o{ almacen_skid_entregas : "origen_actualizado_por_id"
    usuarios ||--o{ almacen_skid_mensual : "actualizado_por_id"
    clientes_firebase ||--o{ almacen_skid_mensual : "cliente_id"
    usuarios ||--o{ almacen_skid_mensual : "creado_por_id"
    usuarios ||--o{ almacen_tarifa_tarifario : "actualizado_por_id"
    usuarios ||--o{ almacen_tarifa_tarifario : "creado_por_id"
    usuarios ||--o{ av_almacen_recibos : "actualizado_por_id"
    acceso_roles ||--o{ av_almacen_recibos : "confirmed_por_id"
    usuarios ||--o{ av_almacen_recibos : "creado_por_id"
    acceso_roles ||--o{ av_almacen_recibos : "subido_por_id"
    av_almacen_recibos ||--o{ av_almacen_recibos_lineas : "padre_id"
    usuarios ||--o{ av_armado_ulds : "actualizado_por_id"
    usuarios ||--o{ av_armado_ulds : "creado_por_id"
    usuarios ||--o{ av_awb_bitacoras : "actualizado_por_id"
    usuarios ||--o{ av_awb_bitacoras : "creado_por_id"
    usuarios ||--o{ av_config : "actualizado_por_id"
    usuarios ||--o{ av_config : "creado_por_id"
    av_config ||--o{ av_config_features : "padre_id"
    usuarios ||--o{ av_entrega_ordenes : "actualizado_por_id"
    usuarios ||--o{ av_entrega_ordenes : "creado_por_id"
    transp_entrega_seguimiento ||--o{ av_entrega_ordenes : "seguimiento_id"
    usuarios ||--o{ av_facturacion_clientes : "actualizado_por_id"
    usuarios ||--o{ av_facturacion_clientes : "creado_por_id"
    usuarios ||--o{ av_facturacion_config : "actualizado_por_id"
    usuarios ||--o{ av_facturacion_config : "creado_por_id"
    av_facturacion_config ||--o{ av_facturacion_config_brackets : "padre_id"
    av_facturacion_config ||--o{ av_facturacion_config_contactos : "padre_id"
    usuarios ||--o{ av_facturas : "actualizado_por_id"
    usuarios ||--o{ av_facturas : "creado_por_id"
    av_vuelos ||--o{ av_facturas : "vuelo_id"
    av_facturas ||--o{ av_facturas_lineas : "padre_id"
    av_facturas ||--o{ av_facturas_manual_cargos : "padre_id"
    av_facturas ||--o{ av_facturas_vuelos : "padre_id"
    usuarios ||--o{ av_manifiesto_checks : "actualizado_por_id"
    usuarios ||--o{ av_manifiesto_checks : "creado_por_id"
    av_manifiesto_checks ||--o{ av_manifiesto_checks_flagged_keywords : "padre_id"
    usuarios ||--o{ av_manual_cargos : "actualizado_por_id"
    usuarios ||--o{ av_manual_cargos : "creado_por_id"
    acceso_roles ||--o{ av_manual_cargos : "origen_creado_por_id"
    av_vuelos ||--o{ av_manual_cargos : "vuelo_id"
    usuarios ||--o{ av_mercancia_peligrosa_dictionary : "actualizado_por_id"
    usuarios ||--o{ av_mercancia_peligrosa_dictionary : "creado_por_id"
    av_mercancia_peligrosa_dictionary ||--o{ av_mercancia_peligrosa_dictionary_keywords : "padre_id"
    usuarios ||--o{ av_pallet_tags : "actualizado_por_id"
    usuarios ||--o{ av_pallet_tags : "creado_por_id"
    av_pallet_tags ||--o{ av_pallet_tags : "duplicate_of_id"
    av_vuelos ||--o{ av_pallet_tags : "vuelo_id"
    av_pallet_tags ||--o{ av_pallet_tags_lineas : "padre_id"
    usuarios ||--o{ av_physical_piezas : "actualizado_por_id"
    usuarios ||--o{ av_physical_piezas : "creado_por_id"
    av_armado_ulds ||--o{ av_physical_piezas : "uld_id"
    av_almacen_recibos ||--o{ av_physical_piezas : "wr_id"
    usuarios ||--o{ av_tampa_cargo_facturas : "actualizado_por_id"
    usuarios ||--o{ av_tampa_cargo_facturas : "creado_por_id"
    acceso_roles ||--o{ av_tampa_cargo_facturas : "origen_creado_por_id"
    usuarios ||--o{ av_tampa_cargo_factura_lineas : "actualizado_por_id"
    usuarios ||--o{ av_tampa_cargo_factura_lineas : "creado_por_id"
    av_tampa_cargo_facturas ||--o{ av_tampa_cargo_factura_lineas : "factura_id"
    usuarios ||--o{ av_vuelos : "actualizado_por_id"
    acceso_roles ||--o{ av_vuelos : "armado_por_id"
    kpi_meta ||--o{ av_vuelos : "av_sincronizacion_fuente_id"
    usuarios ||--o{ av_vuelos : "creado_por_id"
    av_vuelos ||--o{ av_vuelos_notas : "padre_id"
    usuarios ||--o{ av_vuelo_awbs : "actualizado_por_id"
    kpi_meta ||--o{ av_vuelo_awbs : "av_sincronizacion_fuente_id"
    usuarios ||--o{ av_vuelo_awbs : "creado_por_id"
    acceso_roles ||--o{ av_vuelo_awbs : "scr_corregido_por_id"
    av_vuelos ||--o{ av_vuelo_awbs : "vuelo_id"
    av_vuelo_awbs ||--o{ av_vuelo_awbs_doc_extra_archivos : "padre_id"
    screening_awb_screenings ||--o{ av_vuelo_awbs_scr_certificados : "id_id"
    av_vuelo_awbs ||--o{ av_vuelo_awbs_scr_certificados : "padre_id"
    usuarios ||--o{ bodega_clientes : "actualizado_por_id"
    usuarios ||--o{ bodega_clientes : "creado_por_id"
    bodega_clientes ||--o{ bodega_clientes_correo_recipients : "padre_id"
    usuarios ||--o{ bodega_cliente_tarifa_excepciones : "actualizado_por_id"
    bodega_clientes ||--o{ bodega_cliente_tarifa_excepciones : "cliente_id"
    usuarios ||--o{ bodega_cliente_tarifa_excepciones : "creado_por_id"
    bodega_tarifa_tarifario ||--o{ bodega_cliente_tarifa_excepciones : "tarifa_id"
    usuarios ||--o{ bodega_entrega_ordenes : "actualizado_por_id"
    bodega_clientes ||--o{ bodega_entrega_ordenes : "cliente_id"
    usuarios ||--o{ bodega_entrega_ordenes : "creado_por_id"
    bodega_entrega_seguimiento ||--o{ bodega_entrega_ordenes : "seguimiento_id"
    usuarios ||--o{ bodega_entrega_seguimiento : "actualizado_por_id"
    bodega_clientes ||--o{ bodega_entrega_seguimiento : "cliente_id"
    usuarios ||--o{ bodega_entrega_seguimiento : "creado_por_id"
    usuarios ||--o{ bodega_facturacion_cargos : "actualizado_por_id"
    bodega_clientes ||--o{ bodega_facturacion_cargos : "cliente_id"
    usuarios ||--o{ bodega_facturacion_cargos : "creado_por_id"
    bodega_tarifa_tarifario ||--o{ bodega_facturacion_cargos : "tarifa_id"
    almacen_recibos ||--o{ bodega_facturacion_cargos : "wr_id"
    usuarios ||--o{ bodega_facturas : "actualizado_por_id"
    bodega_clientes ||--o{ bodega_facturas : "cliente_id"
    usuarios ||--o{ bodega_facturas : "creado_por_id"
    acceso_roles ||--o{ bodega_facturas : "resealed_por_id"
    bodega_facturas ||--o{ bodega_facturas_cargos : "padre_id"
    bodega_facturas ||--o{ bodega_facturas_change_bitacora : "padre_id"
    acceso_roles ||--o{ bodega_facturas_change_bitacora : "por_id"
    usuarios ||--o{ bodega_inspeccion_bitacoras : "actualizado_por_id"
    usuarios ||--o{ bodega_inspeccion_bitacoras : "creado_por_id"
    usuarios ||--o{ bodega_ordenes : "actualizado_por_id"
    bodega_clientes ||--o{ bodega_ordenes : "cliente_id"
    usuarios ||--o{ bodega_ordenes : "creado_por_id"
    bodega_entrega_ordenes ||--o{ bodega_ordenes : "do_id"
    almacen_recibos ||--o{ bodega_ordenes : "wr_id"
    bodega_ordenes ||--o{ bodega_ordenes_cargo_lineas : "padre_id"
    bodega_ordenes ||--o{ bodega_ordenes_desarmado_awbs : "padre_id"
    bodega_ordenes ||--o{ bodega_ordenes_documentos : "padre_id"
    bodega_entrega_ordenes ||--o{ bodega_ordenes_servicio_items : "do_id"
    bodega_inspeccion_bitacoras ||--o{ bodega_ordenes_servicio_items : "inspeccion_bitacora_id"
    bodega_ordenes ||--o{ bodega_ordenes_servicio_items : "padre_id"
    bodega_tarifa_tarifario ||--o{ bodega_ordenes_servicio_items : "tarifa_id"
    bodega_ordenes ||--o{ bodega_ordenes_transport_servicios : "padre_id"
    bodega_tarifa_tarifario ||--o{ bodega_ordenes_transport_servicios : "tarifa_id"
    bodega_ordenes ||--o{ bodega_ordenes_wr_servicios : "padre_id"
    bodega_tarifa_tarifario ||--o{ bodega_ordenes_wr_servicios : "tarifa_id"
    usuarios ||--o{ bodega_tarifa_tarifario : "actualizado_por_id"
    usuarios ||--o{ bodega_tarifa_tarifario : "creado_por_id"
    usuarios ||--o{ clientes : "actualizado_por_id"
    usuarios ||--o{ clientes : "creado_por_id"
    usuarios ||--o{ clientes_firebase : "actualizado_por_id"
    usuarios ||--o{ clientes_firebase : "creado_por_id"
    clientes ||--o{ clientes_firebase : "registro_principal_id"
    clientes_firebase ||--o{ clientes_firebase_contactos : "padre_id"
    usuarios ||--o{ cliente_contactos : "actualizado_por_id"
    clientes ||--o{ cliente_contactos : "cliente_id"
    usuarios ||--o{ cliente_contactos : "creado_por_id"
    usuarios ||--o{ cliente_direcciones : "actualizado_por_id"
    clientes ||--o{ cliente_direcciones : "cliente_id"
    usuarios ||--o{ cliente_direcciones : "creado_por_id"
    correcciones ||--o{ correcciones : "revierte_id"
    usuarios ||--o{ documentos : "actualizado_por_id"
    usuarios ||--o{ documentos : "creado_por_id"
    usuarios ||--o{ estados : "actualizado_por_id"
    usuarios ||--o{ estados : "creado_por_id"
    usuarios ||--o{ estado_transiciones : "actualizado_por_id"
    usuarios ||--o{ estado_transiciones : "creado_por_id"
    usuarios ||--o{ fact_cargos : "actualizado_por_id"
    aereo_bookings_firebase ||--o{ fact_cargos : "booking_id"
    clientes_firebase ||--o{ fact_cargos : "cliente_id"
    usuarios ||--o{ fact_cargos : "creado_por_id"
    fact_facturas ||--o{ fact_cargos : "factura_id"
    fact_freight_tarifa_excepciones ||--o{ fact_cargos : "freight_excepcion_id"
    fact_freight_tarifas ||--o{ fact_cargos : "freight_tarifa_id"
    acceso_roles ||--o{ fact_cargos : "minimo_waived_por_id"
    acceso_roles ||--o{ fact_cargos : "tarifa_ajustado_por_id"
    fact_tarifa_tarifario ||--o{ fact_cargos : "tarifa_id"
    usuarios ||--o{ fact_cliente_notices : "actualizado_por_id"
    usuarios ||--o{ fact_cliente_notices : "creado_por_id"
    acceso_roles ||--o{ fact_cliente_notices : "origen_actualizado_por_id"
    usuarios ||--o{ fact_credito_notas : "actualizado_por_id"
    usuarios ||--o{ fact_credito_notas : "creado_por_id"
    fact_facturas ||--o{ fact_credito_notas : "factura_id"
    usuarios ||--o{ fact_facturas : "actualizado_por_id"
    clientes_firebase ||--o{ fact_facturas : "cliente_id"
    usuarios ||--o{ fact_facturas : "creado_por_id"
    acceso_roles ||--o{ fact_facturas : "facturacion_review_dismissed_por_id"
    acceso_roles ||--o{ fact_facturas : "origen_creado_por_id"
    fact_facturas ||--o{ fact_facturas_facturacion_review_details : "padre_id"
    fact_facturas ||--o{ fact_facturas_redondeo_flete : "padre_id"
    acceso_roles ||--o{ fact_facturas_redondeo_flete : "tarifa_manual_por_id"
    usuarios ||--o{ fact_freight_tarifas : "actualizado_por_id"
    usuarios ||--o{ fact_freight_tarifas : "creado_por_id"
    acceso_roles ||--o{ fact_freight_tarifas : "origen_actualizado_por_id"
    acceso_roles ||--o{ fact_freight_tarifas : "origen_creado_por_id"
    usuarios ||--o{ fact_freight_tarifa_excepciones : "actualizado_por_id"
    clientes_firebase ||--o{ fact_freight_tarifa_excepciones : "cliente_id"
    usuarios ||--o{ fact_freight_tarifa_excepciones : "creado_por_id"
    fact_freight_tarifas ||--o{ fact_freight_tarifa_excepciones : "tarifa_id"
    usuarios ||--o{ fact_freight_tarifa_historial : "actualizado_por_id"
    clientes_firebase ||--o{ fact_freight_tarifa_historial : "cliente_id"
    usuarios ||--o{ fact_freight_tarifa_historial : "creado_por_id"
    fact_freight_tarifa_excepciones ||--o{ fact_freight_tarifa_historial : "excepcion_id"
    acceso_roles ||--o{ fact_freight_tarifa_historial : "por_id"
    acceso_usuario_roles ||--o{ fact_freight_tarifa_historial : "por_uid_id"
    fact_freight_tarifa_historial ||--o{ fact_freight_tarifa_historial_cambios : "padre_id"
    usuarios ||--o{ fact_profiles : "actualizado_por_id"
    integ_hoja_sincronizacion_configs ||--o{ fact_profiles : "cliente_id"
    usuarios ||--o{ fact_profiles : "creado_por_id"
    fact_profiles ||--o{ fact_profiles_automatico_cargos : "padre_id"
    usuarios ||--o{ fact_tarifa_cierre : "actualizado_por_id"
    clientes_firebase ||--o{ fact_tarifa_cierre : "cliente_id"
    usuarios ||--o{ fact_tarifa_cierre : "creado_por_id"
    acceso_roles ||--o{ fact_tarifa_cierre : "por_id"
    aereo_vuelos_firebase ||--o{ fact_tarifa_cierre : "vuelo_id"
    usuarios ||--o{ fact_tarifa_cliente_excepciones : "actualizado_por_id"
    clientes_firebase ||--o{ fact_tarifa_cliente_excepciones : "cliente_id"
    usuarios ||--o{ fact_tarifa_cliente_excepciones : "creado_por_id"
    usuarios ||--o{ fact_tarifa_tarifario : "actualizado_por_id"
    usuarios ||--o{ fact_tarifa_tarifario : "creado_por_id"
    usuarios ||--o{ integ_airfreight_iac_config : "actualizado_por_id"
    usuarios ||--o{ integ_airfreight_iac_config : "creado_por_id"
    acceso_roles ||--o{ integ_airfreight_iac_config : "origen_actualizado_por_id"
    integ_airfreight_iac_config ||--o{ integ_airfreight_iac_config_aerolinea_accounts : "padre_id"
    integ_airfreight_iac_config ||--o{ integ_airfreight_iac_config_authorized_reps : "padre_id"
    usuarios ||--o{ integ_hoja_sincronizacion_alertas : "actualizado_por_id"
    integ_hoja_sincronizacion_configs ||--o{ integ_hoja_sincronizacion_alertas : "cliente_id"
    usuarios ||--o{ integ_hoja_sincronizacion_alertas : "creado_por_id"
    integ_hoja_sincronizacion_alertas ||--o{ integ_hoja_sincronizacion_alertas_diffs : "padre_id"
    usuarios ||--o{ integ_hoja_sincronizacion_configs : "actualizado_por_id"
    integ_hoja_sincronizacion_configs ||--o{ integ_hoja_sincronizacion_configs : "cliente_id"
    usuarios ||--o{ integ_hoja_sincronizacion_configs : "creado_por_id"
    usuarios ||--o{ integ_hoja_sincronizacion_corridas : "actualizado_por_id"
    integ_hoja_sincronizacion_configs ||--o{ integ_hoja_sincronizacion_corridas : "cliente_id"
    usuarios ||--o{ integ_hoja_sincronizacion_corridas : "creado_por_id"
    integ_hoja_sincronizacion_corridas ||--o{ integ_hoja_sincronizacion_corridas_escrituras : "padre_id"
    integ_hoja_sincronizacion_corridas ||--o{ integ_hoja_sincronizacion_corridas_tab_col_maps : "padre_id"
    usuarios ||--o{ integ_hoja_sincronizacion_global : "actualizado_por_id"
    usuarios ||--o{ integ_hoja_sincronizacion_global : "creado_por_id"
    usuarios ||--o{ integ_hoja_sincronizacion_instantaneas : "actualizado_por_id"
    integ_hoja_sincronizacion_configs ||--o{ integ_hoja_sincronizacion_instantaneas : "cliente_id"
    usuarios ||--o{ integ_hoja_sincronizacion_instantaneas : "creado_por_id"
    usuarios ||--o{ integ_hoja_sincronizacion_pedidos : "actualizado_por_id"
    integ_hoja_sincronizacion_configs ||--o{ integ_hoja_sincronizacion_pedidos : "cliente_id"
    usuarios ||--o{ integ_hoja_sincronizacion_pedidos : "creado_por_id"
    usuarios ||--o{ integ_hoja_sincronizacion_prueba_corridas : "actualizado_por_id"
    integ_hoja_sincronizacion_configs ||--o{ integ_hoja_sincronizacion_prueba_corridas : "cliente_id"
    usuarios ||--o{ integ_hoja_sincronizacion_prueba_corridas : "creado_por_id"
    integ_hoja_sincronizacion_configs ||--o{ integ_hoja_sincronizacion_prueba_corridas_16n8ce : "cliente_id"
    integ_hoja_sincronizacion_prueba_corridas ||--o{ integ_hoja_sincronizacion_prueba_corridas_16n8ce : "padre_id"
    integ_hoja_sincronizacion_prueba_corridas ||--o{ integ_hoja_sincronizacion_prueba_corridas_avisos : "padre_id"
    integ_hoja_sincronizacion_prueba_corridas ||--o{ integ_hoja_sincronizacion_prueba_corridas_issues : "padre_id"
    integ_hoja_sincronizacion_prueba_corridas ||--o{ integ_hoja_sincronizacion_prueba_corridas_k1l9s8 : "padre_id"
    usuarios ||--o{ integ_hoja_sincronizacion_vuelo_auditoria : "actualizado_por_id"
    usuarios ||--o{ integ_hoja_sincronizacion_vuelo_auditoria : "creado_por_id"
    usuarios ||--o{ integ_iac_config : "actualizado_por_id"
    usuarios ||--o{ integ_iac_config : "creado_por_id"
    usuarios ||--o{ integ_seguimiento_config : "actualizado_por_id"
    usuarios ||--o{ integ_seguimiento_config : "creado_por_id"
    integ_seguimiento_config ||--o{ integ_seguimiento_config_ultimo_corrida_debug : "padre_id"
    integ_seguimiento_config ||--o{ integ_seguimiento_config_ultimo_corrida_errores : "padre_id"
    usuarios ||--o{ integ_transport_hoja_alertas : "actualizado_por_id"
    acceso_roles ||--o{ integ_transport_hoja_alertas : "called_por_id"
    usuarios ||--o{ integ_transport_hoja_alertas : "creado_por_id"
    usuarios ||--o{ integ_transport_hoja_config : "actualizado_por_id"
    usuarios ||--o{ integ_transport_hoja_config : "creado_por_id"
    usuarios ||--o{ integ_transport_hoja_corridas : "actualizado_por_id"
    usuarios ||--o{ integ_transport_hoja_corridas : "creado_por_id"
    usuarios ||--o{ integ_transport_hoja_global : "actualizado_por_id"
    usuarios ||--o{ integ_transport_hoja_global : "creado_por_id"
    usuarios ||--o{ integ_workspace_sincronizacion_corridas : "actualizado_por_id"
    usuarios ||--o{ integ_workspace_sincronizacion_corridas : "creado_por_id"
    acceso_roles ||--o{ integ_workspace_sincronizacion_corridas : "impersonando_id"
    usuarios ||--o{ kpi_costos_cargos : "actualizado_por_id"
    usuarios ||--o{ kpi_costos_cargos : "creado_por_id"
    kpi_costos_lineas ||--o{ kpi_costos_cargos : "linea_id"
    usuarios ||--o{ kpi_costos_dia : "actualizado_por_id"
    usuarios ||--o{ kpi_costos_dia : "creado_por_id"
    kpi_costos_cargos ||--o{ kpi_costos_dia_manual : "cargo_id"
    kpi_costos_lineas ||--o{ kpi_costos_dia_manual : "linea_id"
    kpi_costos_dia ||--o{ kpi_costos_dia_manual : "padre_id"
    usuarios ||--o{ kpi_costos_lineas : "actualizado_por_id"
    usuarios ||--o{ kpi_costos_lineas : "creado_por_id"
    usuarios ||--o{ kpi_costos_pedidos : "actualizado_por_id"
    usuarios ||--o{ kpi_costos_pedidos : "creado_por_id"
    usuarios ||--o{ kpi_guias : "actualizado_por_id"
    aereo_bookings_firebase ||--o{ kpi_guias : "booking_id"
    clientes_firebase ||--o{ kpi_guias : "cliente_id"
    usuarios ||--o{ kpi_guias : "creado_por_id"
    kpi_guias ||--o{ kpi_guias : "fila_id"
    aereo_vuelos_firebase ||--o{ kpi_guias : "vuelo_id"
    usuarios ||--o{ kpi_hechos_recepcion : "actualizado_por_id"
    usuarios ||--o{ kpi_hechos_recepcion : "creado_por_id"
    usuarios ||--o{ kpi_meta : "actualizado_por_id"
    usuarios ||--o{ kpi_meta : "creado_por_id"
    usuarios ||--o{ kpi_metas : "actualizado_por_id"
    integ_hoja_sincronizacion_configs ||--o{ kpi_metas : "cliente_id"
    usuarios ||--o{ kpi_metas : "creado_por_id"
    usuarios ||--o{ kpi_pedidos : "actualizado_por_id"
    usuarios ||--o{ kpi_pedidos : "creado_por_id"
    usuarios ||--o{ mant_agente_estado : "actualizado_por_id"
    usuarios ||--o{ mant_agente_estado : "creado_por_id"
    usuarios ||--o{ mant_almacen_reassign_bitacora : "actualizado_por_id"
    usuarios ||--o{ mant_almacen_reassign_bitacora : "creado_por_id"
    usuarios ||--o{ mant_crosscheck_informes : "actualizado_por_id"
    integ_hoja_sincronizacion_configs ||--o{ mant_crosscheck_informes : "cliente_id"
    usuarios ||--o{ mant_crosscheck_informes : "creado_por_id"
    mant_crosscheck_informes ||--o{ mant_crosscheck_informes_facturacion_no_factura : "padre_id"
    mant_crosscheck_informes ||--o{ mant_crosscheck_informes_no_facturacion : "padre_id"
    fact_facturas ||--o{ mant_crosscheck_informes_vuelo_mismatches : "invoiceid_id"
    mant_crosscheck_informes ||--o{ mant_crosscheck_informes_vuelo_mismatches : "padre_id"
    usuarios ||--o{ mant_deletion_bitacora : "actualizado_por_id"
    usuarios ||--o{ mant_deletion_bitacora : "creado_por_id"
    acceso_roles ||--o{ mant_deletion_bitacora : "por_id"
    aereo_vuelos_firebase ||--o{ mant_deletion_bitacora : "vuelo_id"
    mant_deletion_bitacora ||--o{ mant_deletion_bitacora_cargos : "padre_id"
    bodega_facturacion_cargos ||--o{ mant_deletion_bitacora_no_tocados_por_est_qm8zam : "id_id"
    mant_deletion_bitacora ||--o{ mant_deletion_bitacora_no_tocados_por_est_qm8zam : "padre_id"
    usuarios ||--o{ mant_metricas_diario : "actualizado_por_id"
    usuarios ||--o{ mant_metricas_diario : "creado_por_id"
    mant_metricas_diario ||--o{ mant_metricas_diario_metricas : "padre_id"
    usuarios ||--o{ mant_respaldo_documentos : "actualizado_por_id"
    integ_hoja_sincronizacion_configs ||--o{ mant_respaldo_documentos : "cliente_id"
    usuarios ||--o{ mant_respaldo_documentos : "creado_por_id"
    acceso_roles ||--o{ mant_respaldo_documentos : "tomado_por_id"
    mant_respaldo_documentos ||--o{ mant_respaldo_documentos_destinos : "padre_id"
    mant_respaldo_documentos ||--o{ mant_respaldo_documentos_guias : "padre_id"
    usuarios ||--o{ mant_respaldo_express_linea : "actualizado_por_id"
    usuarios ||--o{ mant_respaldo_express_linea : "creado_por_id"
    usuarios ||--o{ mant_uld_returns_correccion_bitacora : "actualizado_por_id"
    acceso_roles ||--o{ mant_uld_returns_correccion_bitacora : "called_por_id"
    usuarios ||--o{ mant_uld_returns_correccion_bitacora : "creado_por_id"
    uld_returns ||--o{ mant_uld_returns_correccion_bitacora_detalle : "id_id"
    mant_uld_returns_correccion_bitacora ||--o{ mant_uld_returns_correccion_bitacora_detalle : "padre_id"
    uld_returns ||--o{ mant_uld_returns_correccion_bitacora_fren_1nmhwl : "id_id"
    mant_uld_returns_correccion_bitacora ||--o{ mant_uld_returns_correccion_bitacora_fren_1nmhwl : "padre_id"
    usuarios ||--o{ mant_uld_returns_subido_en_bitacora : "actualizado_por_id"
    acceso_roles ||--o{ mant_uld_returns_subido_en_bitacora : "called_por_id"
    usuarios ||--o{ mant_uld_returns_subido_en_bitacora : "creado_por_id"
    uld_returns ||--o{ mant_uld_returns_subido_en_bitacora_fecha_11ca6p : "id_id"
    mant_uld_returns_subido_en_bitacora ||--o{ mant_uld_returns_subido_en_bitacora_fecha_11ca6p : "padre_id"
    usuarios ||--o{ modulos : "actualizado_por_id"
    usuarios ||--o{ modulos : "creado_por_id"
    usuarios ||--o{ numeraciones : "actualizado_por_id"
    usuarios ||--o{ numeraciones : "creado_por_id"
    usuarios ||--o{ otros_sub_lineas : "actualizado_por_id"
    usuarios ||--o{ otros_sub_lineas : "creado_por_id"
    usuarios ||--o{ otros_sub_sku_lineas : "actualizado_por_id"
    usuarios ||--o{ otros_sub_sku_lineas : "creado_por_id"
    usuarios ||--o{ parametros : "actualizado_por_id"
    usuarios ||--o{ parametros : "creado_por_id"
    usuarios ||--o{ permisos : "actualizado_por_id"
    usuarios ||--o{ permisos : "creado_por_id"
    modulos ||--o{ permisos : "modulo_id"
    usuarios ||--o{ personal_acciones : "actualizado_por_id"
    usuarios ||--o{ personal_acciones : "creado_por_id"
    personal_fichajes ||--o{ personal_acciones : "fichaje_id"
    acceso_usuario_roles ||--o{ personal_acciones : "jefe_id"
    personal_pallet_valor ||--o{ personal_acciones : "pallet_id"
    acceso_usuario_roles ||--o{ personal_acciones : "por_uid_id"
    personal_pallet_valor ||--o{ personal_acciones : "uld_id"
    usuarios ||--o{ personal_aparatos : "actualizado_por_id"
    usuarios ||--o{ personal_aparatos : "creado_por_id"
    usuarios ||--o{ personal_bitacora : "actualizado_por_id"
    usuarios ||--o{ personal_bitacora : "creado_por_id"
    personal_fichajes ||--o{ personal_bitacora : "fichaje_id"
    personal_pallet_valor ||--o{ personal_bitacora : "pallet_id"
    personal_fichajes ||--o{ personal_bitacora : "pendiente_id"
    personal_pallet_valor ||--o{ personal_bitacora : "reuso_de_id"
    personal_pallet_valor ||--o{ personal_bitacora : "uld_id"
    usuarios ||--o{ personal_config : "actualizado_por_id"
    usuarios ||--o{ personal_config : "creado_por_id"
    acceso_roles ||--o{ personal_config : "origen_actualizado_por_id"
    personal_config ||--o{ personal_config_categorias : "padre_id"
    personal_config ||--o{ personal_config_posiciones : "padre_id"
    personal_config ||--o{ personal_config_tipos : "padre_id"
    usuarios ||--o{ personal_fichajes : "actualizado_por_id"
    personal_aparatos ||--o{ personal_fichajes : "aparato_id"
    usuarios ||--o{ personal_fichajes : "creado_por_id"
    acceso_usuario_roles ||--o{ personal_fichajes : "jefe_id"
    personal_fichajes ||--o{ personal_fichajes : "pendiente_id"
    personal_fichajes ||--o{ personal_fichajes_correcciones : "padre_id"
    acceso_usuario_roles ||--o{ personal_fichajes_correcciones : "por_uid_id"
    usuarios ||--o{ personal_intentos : "actualizado_por_id"
    usuarios ||--o{ personal_intentos : "creado_por_id"
    usuarios ||--o{ personal_pallets : "actualizado_por_id"
    usuarios ||--o{ personal_pallets : "creado_por_id"
    acceso_usuario_roles ||--o{ personal_pallets : "jefe_id"
    personal_pallet_valor ||--o{ personal_pallets : "reuso_de_id"
    personal_pallet_valor ||--o{ personal_pallets : "uld_id"
    personal_pallets ||--o{ personal_pallets_correcciones : "padre_id"
    acceso_usuario_roles ||--o{ personal_pallets_correcciones : "por_uid_id"
    usuarios ||--o{ personal_pallet_valor : "actualizado_por_id"
    usuarios ||--o{ personal_pallet_valor : "creado_por_id"
    acceso_usuario_roles ||--o{ personal_pallet_valor : "jefe_id"
    personal_pallet_valor ||--o{ personal_pallet_valor : "uld_id"
    usuarios ||--o{ personal_pendientes : "actualizado_por_id"
    usuarios ||--o{ personal_pendientes : "creado_por_id"
    personal_fichajes ||--o{ personal_pendientes : "entrada_id"
    acceso_usuario_roles ||--o{ personal_pendientes : "jefe_id"
    acceso_usuario_roles ||--o{ personal_pendientes : "resuelto_por_uid_id"
    personal_fichajes ||--o{ personal_pendientes : "salida_id"
    usuarios ||--o{ personal_productividad_semanas : "actualizado_por_id"
    usuarios ||--o{ personal_productividad_semanas : "creado_por_id"
    acceso_usuario_roles ||--o{ personal_productividad_semanas : "liquidada_por_uid_id"
    personal_productividad_semanas ||--o{ personal_productividad_semanas_emisiones : "padre_id"
    acceso_usuario_roles ||--o{ personal_productividad_semanas_emisiones : "por_uid_id"
    personal_productividad_semanas ||--o{ personal_productividad_semanas_filas : "padre_id"
    usuarios ||--o{ personal_quincenas : "actualizado_por_id"
    usuarios ||--o{ personal_quincenas : "creado_por_id"
    acceso_usuario_roles ||--o{ personal_quincenas : "liquidada_por_uid_id"
    personal_quincenas ||--o{ personal_quincenas_emisiones : "padre_id"
    acceso_usuario_roles ||--o{ personal_quincenas_emisiones : "por_uid_id"
    personal_quincenas ||--o{ personal_quincenas_filas : "padre_id"
    usuarios ||--o{ puntos_no_retorno : "actualizado_por_id"
    usuarios ||--o{ puntos_no_retorno : "creado_por_id"
    usuarios ||--o{ roles : "actualizado_por_id"
    usuarios ||--o{ roles : "creado_por_id"
    usuarios ||--o{ rol_permiso : "actualizado_por_id"
    usuarios ||--o{ rol_permiso : "creado_por_id"
    permisos ||--o{ rol_permiso : "permiso_id"
    roles ||--o{ rol_permiso : "rol_id"
    usuarios ||--o{ screening_ajustes : "actualizado_por_id"
    usuarios ||--o{ screening_ajustes : "creado_por_id"
    screening_awb_screening_corridas ||--o{ screening_ajustes : "lock_corrida_id"
    screening_awb_screening_corridas ||--o{ screening_ajustes : "ultimo_corrida_id"
    usuarios ||--o{ screening_ajustes_screening_settings : "actualizado_por_id"
    usuarios ||--o{ screening_ajustes_screening_settings : "creado_por_id"
    usuarios ||--o{ screening_alertas : "actualizado_por_id"
    usuarios ||--o{ screening_alertas : "creado_por_id"
    screening_correos ||--o{ screening_alertas : "gmail_mensaje_id"
    screening_correos ||--o{ screening_alertas : "gmail_thread_id"
    screening_awb_screenings ||--o{ screening_alertas : "screening_id"
    screening_alertas ||--o{ screening_alertas_certificado_pdfs : "padre_id"
    screening_alertas ||--o{ screening_alertas_options : "padre_id"
    usuarios ||--o{ screening_awb_screenings : "actualizado_por_id"
    screening_awb_screenings ||--o{ screening_awb_screenings : "alerta_id"
    screening_awb_screening_corridas ||--o{ screening_awb_screenings : "corrida_id"
    usuarios ||--o{ screening_awb_screenings : "creado_por_id"
    screening_awb_screenings ||--o{ screening_awb_screenings : "duplicate_of_id"
    screening_correos ||--o{ screening_awb_screenings : "gmail_mensaje_id"
    screening_awb_screening_manual ||--o{ screening_awb_screenings : "manual_entry_id"
    acceso_roles ||--o{ screening_awb_screenings : "subido_por_id"
    screening_awb_screening_uploads ||--o{ screening_awb_screenings : "upload_id"
    screening_awb_screenings ||--o{ screening_awb_screenings_certificado_pdfs : "padre_id"
    usuarios ||--o{ screening_awb_screening_corridas : "actualizado_por_id"
    screening_awb_screening_corridas ||--o{ screening_awb_screening_corridas : "corrida_id"
    usuarios ||--o{ screening_awb_screening_corridas : "creado_por_id"
    screening_awb_screenings ||--o{ screening_awb_screening_corridas_details : "duplicate_of_id"
    screening_awb_screenings ||--o{ screening_awb_screening_corridas_details : "id_id"
    screening_awb_screening_corridas ||--o{ screening_awb_screening_corridas_details : "padre_id"
    usuarios ||--o{ screening_awb_screening_disparadores : "actualizado_por_id"
    usuarios ||--o{ screening_awb_screening_disparadores : "creado_por_id"
    usuarios ||--o{ screening_awb_screening_docs : "actualizado_por_id"
    usuarios ||--o{ screening_awb_screening_docs : "creado_por_id"
    screening_awb_screening_docs ||--o{ screening_awb_screening_docs_archivos : "padre_id"
    usuarios ||--o{ screening_awb_screening_manual : "actualizado_por_id"
    usuarios ||--o{ screening_awb_screening_manual : "creado_por_id"
    screening_awb_screenings ||--o{ screening_awb_screening_manual : "screening_id"
    usuarios ||--o{ screening_awb_screening_uploads : "actualizado_por_id"
    usuarios ||--o{ screening_awb_screening_uploads : "creado_por_id"
    screening_awb_screenings ||--o{ screening_awb_screening_uploads_lineas : "duplicate_of_id"
    screening_awb_screening_uploads ||--o{ screening_awb_screening_uploads_lineas : "padre_id"
    usuarios ||--o{ screening_certificados : "actualizado_por_id"
    usuarios ||--o{ screening_certificados : "creado_por_id"
    av_vuelos ||--o{ screening_certificados : "vuelo_id"
    screening_certificados ||--o{ screening_certificados_uld_lineas : "padre_id"
    usuarios ||--o{ screening_correos : "actualizado_por_id"
    screening_awb_screening_corridas ||--o{ screening_correos : "corrida_id"
    usuarios ||--o{ screening_correos : "creado_por_id"
    screening_correos ||--o{ screening_correos : "gmail_mensaje_id"
    screening_correos ||--o{ screening_correos_certificado_pdfs : "padre_id"
    usuarios ||--o{ screening_disparadores : "actualizado_por_id"
    usuarios ||--o{ screening_disparadores : "creado_por_id"
    usuarios ||--o{ screening_dryrun : "actualizado_por_id"
    usuarios ||--o{ screening_dryrun : "creado_por_id"
    screening_dryrun ||--o{ screening_dryrun_diag : "padre_id"
    screening_dryrun ||--o{ screening_dryrun_escrituras : "padre_id"
    usuarios ||--o{ screening_events : "actualizado_por_id"
    usuarios ||--o{ screening_events : "creado_por_id"
    usuarios ||--o{ screening_k9_config : "actualizado_por_id"
    usuarios ||--o{ screening_k9_config : "creado_por_id"
    acceso_roles ||--o{ screening_k9_config : "origen_actualizado_por_id"
    screening_k9_config ||--o{ screening_k9_config_historial_tarifas : "padre_id"
    screening_k9_config ||--o{ screening_k9_config_preset : "padre_id"
    usuarios ||--o{ screening_k9_dias : "actualizado_por_id"
    usuarios ||--o{ screening_k9_dias : "creado_por_id"
    screening_k9_envios ||--o{ screening_k9_dias : "envio_envio_id"
    screening_k9_dias ||--o{ screening_k9_dias_bloques : "padre_id"
    screening_k9_envios ||--o{ screening_k9_dias_cambios_enviados : "envio_id"
    screening_k9_dias ||--o{ screening_k9_dias_cambios_enviados : "padre_id"
    screening_k9_dias ||--o{ screening_k9_dias_correcciones : "padre_id"
    screening_k9_dias ||--o{ screening_k9_dias_plan : "padre_id"
    screening_k9_dias ||--o{ screening_k9_dias_ultimo_enviado : "padre_id"
    screening_k9_dias ||--o{ screening_k9_dias_ultimo_enviado_bloques : "padre_id"
    usuarios ||--o{ screening_k9_envios : "actualizado_por_id"
    usuarios ||--o{ screening_k9_envios : "creado_por_id"
    usuarios ||--o{ screening_k9_facturas : "actualizado_por_id"
    usuarios ||--o{ screening_k9_facturas : "creado_por_id"
    screening_k9_facturas ||--o{ screening_k9_facturas : "duplicada_de_id"
    acceso_roles ||--o{ screening_k9_facturas : "espera_correccion_por_id"
    acceso_roles ||--o{ screening_k9_facturas : "revisada_por_id"
    acceso_roles ||--o{ screening_k9_facturas : "subida_por_id"
    screening_k9_facturas ||--o{ screening_k9_facturas_lineas : "padre_id"
    usuarios ||--o{ transp_chofer_cola : "actualizado_por_id"
    usuarios ||--o{ transp_chofer_cola : "creado_por_id"
    transp_proveedores_vendors ||--o{ transp_chofer_cola : "proveedor_id"
    usuarios ||--o{ transp_config : "actualizado_por_id"
    usuarios ||--o{ transp_config : "creado_por_id"
    usuarios ||--o{ transp_entrega_ordenes : "actualizado_por_id"
    usuarios ||--o{ transp_entrega_ordenes : "creado_por_id"
    aereo_bookings_firebase ||--o{ transp_entrega_ordenes_awb_entries : "booking_id"
    clientes_firebase ||--o{ transp_entrega_ordenes_awb_entries : "cliente_id"
    transp_entrega_ordenes ||--o{ transp_entrega_ordenes_awb_entries : "padre_id"
    usuarios ||--o{ transp_entrega_seguimiento : "actualizado_por_id"
    usuarios ||--o{ transp_entrega_seguimiento : "creado_por_id"
    transp_proveedores_vendors ||--o{ transp_entrega_seguimiento : "proveedor_id"
    usuarios ||--o{ transp_facturas : "actualizado_por_id"
    transp_facturas ||--o{ transp_facturas : "aplica_a_id"
    usuarios ||--o{ transp_facturas : "creado_por_id"
    transp_facturas ||--o{ transp_facturas : "duplicada_de_id"
    acceso_roles ||--o{ transp_facturas : "espera_correccion_por_id"
    acceso_roles ||--o{ transp_facturas : "fecha_corregida_por_id"
    transp_facturas ||--o{ transp_facturas : "reemplazada_por_id"
    transp_facturas ||--o{ transp_facturas : "reemplaza_a_id"
    acceso_roles ||--o{ transp_facturas : "revisada_por_id"
    acceso_roles ||--o{ transp_facturas : "subida_por_id"
    transp_facturas ||--o{ transp_facturas_lineas : "padre_id"
    usuarios ||--o{ transp_hechos_entrega : "actualizado_por_id"
    usuarios ||--o{ transp_hechos_entrega : "creado_por_id"
    transp_hechos_entrega ||--o{ transp_hechos_entrega : "do_numero_id"
    transp_hechos_entrega ||--o{ transp_hechos_entrega : "id_id"
    transp_tarifas ||--o{ transp_hechos_entrega : "tarifa_id"
    usuarios ||--o{ transp_hechos_recogida : "actualizado_por_id"
    usuarios ||--o{ transp_hechos_recogida : "creado_por_id"
    aereo_recepciones_firebase ||--o{ transp_hechos_recogida : "id_id"
    transp_tarifas ||--o{ transp_hechos_recogida : "tarifa_id"
    usuarios ||--o{ transp_horarios : "actualizado_por_id"
    usuarios ||--o{ transp_horarios : "creado_por_id"
    usuarios ||--o{ transp_kpi_dia : "actualizado_por_id"
    usuarios ||--o{ transp_kpi_dia : "creado_por_id"
    transp_tarifas ||--o{ transp_kpi_dia : "semana_cot_tarifa_id"
    usuarios ||--o{ transp_meta : "actualizado_por_id"
    usuarios ||--o{ transp_meta : "creado_por_id"
    usuarios ||--o{ transp_pedidos : "actualizado_por_id"
    usuarios ||--o{ transp_pedidos : "creado_por_id"
    acceso_roles ||--o{ transp_pedidos : "por_id"
    acceso_roles ||--o{ transp_pedidos : "resultado_por_id"
    usuarios ||--o{ transp_proveedores : "actualizado_por_id"
    usuarios ||--o{ transp_proveedores : "creado_por_id"
    usuarios ||--o{ transp_proveedores_vendors : "actualizado_por_id"
    usuarios ||--o{ transp_proveedores_vendors : "creado_por_id"
    usuarios ||--o{ transp_proveedor_handling_exclusiones : "actualizado_por_id"
    usuarios ||--o{ transp_proveedor_handling_exclusiones : "creado_por_id"
    acceso_roles ||--o{ transp_proveedor_handling_exclusiones : "origen_creado_por_id"
    usuarios ||--o{ transp_proveedor_usuarios : "actualizado_por_id"
    usuarios ||--o{ transp_proveedor_usuarios : "creado_por_id"
    transp_proveedores_vendors ||--o{ transp_proveedor_usuarios : "proveedor_id"
    acceso_usuario_roles ||--o{ transp_proveedor_usuarios : "uid_id"
    usuarios ||--o{ transp_tarifas : "actualizado_por_id"
    usuarios ||--o{ transp_tarifas : "creado_por_id"
    usuarios ||--o{ transp_ts_config : "actualizado_por_id"
    usuarios ||--o{ transp_ts_config : "creado_por_id"
    acceso_roles ||--o{ transp_ts_config : "origen_actualizado_por_id"
    usuarios ||--o{ transp_ts_dias : "actualizado_por_id"
    usuarios ||--o{ transp_ts_dias : "creado_por_id"
    transp_ts_envios ||--o{ transp_ts_dias_cambios_enviados : "envio_id"
    transp_ts_dias ||--o{ transp_ts_dias_cambios_enviados : "padre_id"
    acceso_roles ||--o{ transp_ts_dias_cambios_enviados : "por_id"
    transp_ts_dias ||--o{ transp_ts_dias_camiones : "padre_id"
    acceso_roles ||--o{ transp_ts_dias_llegadas : "anulada_por_id"
    transp_ts_dias ||--o{ transp_ts_dias_llegadas : "padre_id"
    acceso_roles ||--o{ transp_ts_dias_llegadas : "por_id"
    transp_ts_dias ||--o{ transp_ts_dias_plan : "padre_id"
    transp_ts_dias ||--o{ transp_ts_dias_ultimo_enviado : "padre_id"
    usuarios ||--o{ transp_ts_envios : "actualizado_por_id"
    usuarios ||--o{ transp_ts_envios : "creado_por_id"
    transp_ts_envios ||--o{ transp_ts_envios_correos : "padre_id"
    usuarios ||--o{ transp_ts_llegadas : "actualizado_por_id"
    usuarios ||--o{ transp_ts_llegadas : "creado_por_id"
    acceso_roles ||--o{ transp_ts_llegadas : "por_id"
    usuarios ||--o{ transp_ts_publico : "actualizado_por_id"
    usuarios ||--o{ transp_ts_publico : "creado_por_id"
    usuarios ||--o{ uld_armado_ulds : "actualizado_por_id"
    av_vuelos ||--o{ uld_armado_ulds : "av_fuente_vuelo_id"
    usuarios ||--o{ uld_armado_ulds : "creado_por_id"
    uld_armado_ulds ||--o{ uld_armado_ulds_av_lineas : "padre_id"
    usuarios ||--o{ uld_kpi_posiciones : "actualizado_por_id"
    clientes_firebase ||--o{ uld_kpi_posiciones : "cliente_id"
    usuarios ||--o{ uld_kpi_posiciones : "creado_por_id"
    uld_armado_ulds ||--o{ uld_kpi_posiciones : "uld_id"
    aereo_vuelos_firebase ||--o{ uld_kpi_posiciones : "vuelo_id"
    uld_kpi_posiciones ||--o{ uld_kpi_posiciones_guias : "padre_id"
    usuarios ||--o{ uld_manual_entries : "actualizado_por_id"
    usuarios ||--o{ uld_manual_entries : "creado_por_id"
    usuarios ||--o{ uld_returns : "actualizado_por_id"
    usuarios ||--o{ uld_returns : "creado_por_id"
    acceso_roles ||--o{ uld_returns : "declared_total_origen_por_id"
    usuarios ||--o{ uld_return_documentos : "actualizado_por_id"
    usuarios ||--o{ uld_return_documentos : "creado_por_id"
    usuarios ||--o{ uld_tipos : "actualizado_por_id"
    usuarios ||--o{ uld_tipos : "creado_por_id"
    usuarios ||--o{ usuarios : "actualizado_por_id"
    clientes ||--o{ usuarios : "cliente_id"
    usuarios ||--o{ usuarios : "creado_por_id"
    usuarios ||--o{ usuario_rol : "actualizado_por_id"
    usuarios ||--o{ usuario_rol : "creado_por_id"
    roles ||--o{ usuario_rol : "rol_id"
    usuarios ||--o{ usuario_rol : "usuario_id"
```

## 3. Todas las relaciones (clave foránea → tabla)

| Tabla | Columna | Apunta a |
|---|---|---|
| acceso_api_auditoria_bitacora | `actualizado_por_id` | usuarios |
| acceso_api_auditoria_bitacora | `booking_id` | aereo_bookings_firebase |
| acceso_api_auditoria_bitacora | `cliente_id` | integ_hoja_sincronizacion_configs |
| acceso_api_auditoria_bitacora | `creado_por_id` | usuarios |
| acceso_api_auditoria_bitacora | `estado_id` | estados |
| acceso_api_auditoria_bitacora | `proveedor_id` | transp_proveedores_vendors |
| acceso_api_auditoria_bitacora | `vuelo_id` | aereo_vuelos_firebase |
| acceso_config | `actualizado_por_id` | usuarios |
| acceso_config | `creado_por_id` | usuarios |
| acceso_config | `estado_id` | estados |
| acceso_config | `impersonar_id` | acceso_roles |
| acceso_config | `origen_actualizado_por_id` | acceso_roles |
| acceso_config_interno_recipients | `padre_id` | acceso_config |
| acceso_config_mcl_cc_recipients | `padre_id` | acceso_config |
| acceso_mcl_usuario_actions | `actualizado_por_id` | usuarios |
| acceso_mcl_usuario_actions | `creado_por_id` | usuarios |
| acceso_mcl_usuario_actions | `estado_id` | estados |
| acceso_mcl_usuario_actions | `solicitado_por_id` | acceso_usuario_roles |
| acceso_roles | `actualizado_por_id` | usuarios |
| acceso_roles | `creado_por_id` | usuarios |
| acceso_roles | `estado_id` | estados |
| acceso_usuario_roles | `actualizado_por_id` | usuarios |
| acceso_usuario_roles | `creado_por_id` | usuarios |
| acceso_usuario_roles | `estado_id` | estados |
| aereo_awb_almacen_notas | `actualizado_por_id` | usuarios |
| aereo_awb_almacen_notas | `awb_id` | aereo_awb_almacen_notas |
| aereo_awb_almacen_notas | `creado_por_id` | usuarios |
| aereo_awb_almacen_notas | `estado_id` | estados |
| aereo_awb_almacen_notas | `forzado_por_id` | acceso_roles |
| aereo_awb_almacen_notas_historial | `padre_id` | aereo_awb_almacen_notas |
| aereo_awb_almacen_notas_historial | `por_id` | acceso_roles |
| aereo_awb_entrega_estado | `actualizado_por_id` | usuarios |
| aereo_awb_entrega_estado | `awb_id` | aereo_awb_entrega_estado |
| aereo_awb_entrega_estado | `creado_por_id` | usuarios |
| aereo_awb_entrega_estado | `estado_id` | estados |
| aereo_awb_entrega_estado_historial | `padre_id` | aereo_awb_entrega_estado |
| aereo_bookings | `actualizado_por_id` | usuarios |
| aereo_bookings | `cliente_id` | clientes |
| aereo_bookings | `creado_por_id` | usuarios |
| aereo_bookings | `estado_id` | estados |
| aereo_bookings | `tipo_booking_id` | aereo_tipos_booking |
| aereo_bookings | `vuelo_id` | aereo_vuelos |
| aereo_bookings_firebase | `actualizado_por_id` | usuarios |
| aereo_bookings_firebase | `cliente_id` | clientes_firebase |
| aereo_bookings_firebase | `creado_por_id` | usuarios |
| aereo_bookings_firebase | `estado_id` | estados |
| aereo_bookings_firebase | `registro_principal_id` | aereo_bookings |
| aereo_bookings_firebase | `released_por_id` | acceso_roles |
| aereo_bookings_firebase_auditoria_bitacora | `padre_id` | aereo_bookings_firebase |
| aereo_bookings_firebase_change_bitacora | `padre_id` | aereo_bookings_firebase |
| aereo_bookings_firebase_cut_pallets | `padre_id` | aereo_bookings_firebase |
| aereo_bultos | `actualizado_por_id` | usuarios |
| aereo_bultos | `creado_por_id` | usuarios |
| aereo_bultos | `estado_id` | estados |
| aereo_bultos | `recepcion_id` | aereo_recepciones |
| aereo_bultos_firebase | `actualizado_por_id` | usuarios |
| aereo_bultos_firebase | `awb_corregida_por_id` | acceso_roles |
| aereo_bultos_firebase | `creado_por_id` | usuarios |
| aereo_bultos_firebase | `estado_id` | estados |
| aereo_bultos_firebase | `registro_principal_id` | aereo_bultos |
| aereo_bultos_firebase | `uld_id` | uld_armado_ulds |
| aereo_clientes_config | `actualizado_por_id` | usuarios |
| aereo_clientes_config | `cliente_id` | clientes |
| aereo_clientes_config | `creado_por_id` | usuarios |
| aereo_clientes_config | `estado_id` | estados |
| aereo_clientes_config | `tipo_booking_defecto_id` | aereo_tipos_booking |
| aereo_destinos | `actualizado_por_id` | usuarios |
| aereo_destinos | `creado_por_id` | usuarios |
| aereo_destinos | `estado_id` | estados |
| aereo_embarcadores_consignatarios | `actualizado_por_id` | usuarios |
| aereo_embarcadores_consignatarios | `creado_por_id` | usuarios |
| aereo_embarcadores_consignatarios | `estado_id` | estados |
| aereo_guias | `actualizado_por_id` | usuarios |
| aereo_guias | `booking_id` | aereo_bookings |
| aereo_guias | `creado_por_id` | usuarios |
| aereo_guias | `estado_id` | estados |
| aereo_holds | `actualizado_por_id` | usuarios |
| aereo_holds | `creado_por_id` | usuarios |
| aereo_holds | `estado_id` | estados |
| aereo_holds | `guia_id` | aereo_guias |
| aereo_holds | `instruccion_por_id` | usuarios |
| aereo_holds_firebase | `actualizado_por_id` | usuarios |
| aereo_holds_firebase | `cliente_id` | clientes_firebase |
| aereo_holds_firebase | `creado_por_id` | usuarios |
| aereo_holds_firebase | `estado_id` | estados |
| aereo_holds_firebase | `instruction_por_id` | acceso_roles |
| aereo_holds_firebase | `registro_principal_id` | aereo_holds |
| aereo_inv_af_guias | `actualizado_por_id` | usuarios |
| aereo_inv_af_guias | `av_vuelo_id` | av_vuelos |
| aereo_inv_af_guias | `booking_id` | aereo_bookings_firebase |
| aereo_inv_af_guias | `cliente_id` | clientes_firebase |
| aereo_inv_af_guias | `creado_por_id` | usuarios |
| aereo_inv_af_guias | `estado_id` | estados |
| aereo_inv_af_guias | `vuelo_id` | aereo_vuelos_firebase |
| aereo_inv_guias | `actualizado_por_id` | usuarios |
| aereo_inv_guias | `af_vuelo_id` | aereo_vuelos_firebase |
| aereo_inv_guias | `av_awb_id` | av_vuelo_awbs |
| aereo_inv_guias | `creado_por_id` | usuarios |
| aereo_inv_guias | `estado_id` | estados |
| aereo_inv_guias | `vuelo_id` | av_vuelos |
| aereo_manifiestos | `actualizado_por_id` | usuarios |
| aereo_manifiestos | `awb_normalized_id` | aereo_manifiestos |
| aereo_manifiestos | `cliente_id` | integ_hoja_sincronizacion_configs |
| aereo_manifiestos | `creado_por_id` | usuarios |
| aereo_manifiestos | `estado_id` | estados |
| aereo_manifiestos_bolsas | `padre_id` | aereo_manifiestos |
| aereo_planes | `actualizado_por_id` | usuarios |
| aereo_planes | `creado_por_id` | usuarios |
| aereo_planes | `estado_id` | estados |
| aereo_recepciones | `actualizado_por_id` | usuarios |
| aereo_recepciones | `creado_por_id` | usuarios |
| aereo_recepciones | `estado_id` | estados |
| aereo_recepciones | `guia_id` | aereo_guias |
| aereo_recepciones | `tipo_carga_id` | aereo_tipos_carga |
| aereo_recepciones_firebase | `actualizado_por_id` | usuarios |
| aereo_recepciones_firebase | `creada_desde_split_de_id` | aereo_recepciones_firebase |
| aereo_recepciones_firebase | `creado_por_id` | usuarios |
| aereo_recepciones_firebase | `estado_id` | estados |
| aereo_recepciones_firebase | `registro_principal_id` | aereo_recepciones |
| aereo_retiro_ordenes | `actualizado_por_id` | usuarios |
| aereo_retiro_ordenes | `creado_por_id` | usuarios |
| aereo_retiro_ordenes | `estado_id` | estados |
| aereo_retiro_ordenes_lineas | `padre_id` | aereo_retiro_ordenes |
| aereo_retiro_vocab | `actualizado_por_id` | usuarios |
| aereo_retiro_vocab | `creado_por_id` | usuarios |
| aereo_retiro_vocab | `estado_id` | estados |
| aereo_retiro_vocab | `normalizado_id` | aereo_retiro_vocab |
| aereo_retiro_vocab | `revisado_por_id` | acceso_roles |
| aereo_splits | `actualizado_por_id` | usuarios |
| aereo_splits | `creado_por_id` | usuarios |
| aereo_splits | `estado_id` | estados |
| aereo_splits | `manifiesto_id` | aereo_manifiestos |
| aereo_split_escaneos | `actualizado_por_id` | usuarios |
| aereo_split_escaneos | `creado_por_id` | usuarios |
| aereo_split_escaneos | `estado_id` | estados |
| aereo_split_escaneos | `split_id` | aereo_manifiestos |
| aereo_tipos_booking | `actualizado_por_id` | usuarios |
| aereo_tipos_booking | `creado_por_id` | usuarios |
| aereo_tipos_booking | `estado_id` | estados |
| aereo_tipos_carga | `actualizado_por_id` | usuarios |
| aereo_tipos_carga | `creado_por_id` | usuarios |
| aereo_tipos_carga | `estado_id` | estados |
| aereo_vuelos | `actualizado_por_id` | usuarios |
| aereo_vuelos | `aerolinea_id` | aerolineas |
| aereo_vuelos | `creado_por_id` | usuarios |
| aereo_vuelos | `destino_aeropuerto_id` | aeropuertos |
| aereo_vuelos | `estado_id` | estados |
| aereo_vuelos | `origen_aeropuerto_id` | aeropuertos |
| aereo_vuelos_firebase | `actualizado_por_id` | usuarios |
| aereo_vuelos_firebase | `creado_por_id` | usuarios |
| aereo_vuelos_firebase | `estado_id` | estados |
| aereo_vuelos_firebase | `registro_principal_id` | aereo_vuelos |
| aereo_vuelos_firebase_clientes | `id_id` | clientes_firebase |
| aereo_vuelos_firebase_clientes | `padre_id` | aereo_vuelos_firebase |
| aereo_vuelos_firebase_doc_distribucion_archivos | `padre_id` | aereo_vuelos_firebase |
| aereo_vuelos_firebase_doc_do_tsa_archivos | `padre_id` | aereo_vuelos_firebase |
| aereo_vuelos_firebase_doc_import_awb_archivos | `padre_id` | aereo_vuelos_firebase |
| aereo_vuelos_firebase_doc_manifesto_archivos | `padre_id` | aereo_vuelos_firebase |
| aereo_vuelos_firebase_vuelo_editado_de | `padre_id` | aereo_vuelos_firebase |
| aerolineas | `actualizado_por_id` | usuarios |
| aerolineas | `creado_por_id` | usuarios |
| aerolineas | `estado_id` | estados |
| aeropuertos | `actualizado_por_id` | usuarios |
| aeropuertos | `creado_por_id` | usuarios |
| aeropuertos | `estado_id` | estados |
| almacen_almacenaje_alertas | `actualizado_por_id` | usuarios |
| almacen_almacenaje_alertas | `cliente_id` | almacen_cliente_facturacion_config |
| almacen_almacenaje_alertas | `creado_por_id` | usuarios |
| almacen_almacenaje_alertas | `estado_id` | estados |
| almacen_almacenaje_alertas | `wr_id` | almacen_inventory_documentos |
| almacen_almacenaje_alerta_corridas | `actualizado_por_id` | usuarios |
| almacen_almacenaje_alerta_corridas | `creado_por_id` | usuarios |
| almacen_almacenaje_alerta_corridas | `estado_id` | estados |
| almacen_almacenaje_alerta_corridas | `requested_por_correo_id` | acceso_roles |
| almacen_clientes | `actualizado_por_id` | usuarios |
| almacen_clientes | `creado_por_id` | usuarios |
| almacen_clientes | `estado_id` | estados |
| almacen_clientes_consignatarios | `padre_id` | almacen_clientes |
| almacen_clientes_correo_recipients | `padre_id` | almacen_clientes |
| almacen_clientes_embarcadores | `padre_id` | almacen_clientes |
| almacen_cliente_facturacion_config | `actualizado_por_id` | usuarios |
| almacen_cliente_facturacion_config | `creado_por_id` | usuarios |
| almacen_cliente_facturacion_config | `estado_id` | estados |
| almacen_cliente_facturacion_tarifas | `actualizado_por_id` | usuarios |
| almacen_cliente_facturacion_tarifas | `cliente_id` | almacen_cliente_facturacion_config |
| almacen_cliente_facturacion_tarifas | `creado_por_id` | usuarios |
| almacen_cliente_facturacion_tarifas | `estado_id` | estados |
| almacen_cliente_facturacion_tarifas | `tarifa_id` | almacen_tarifa_tarifario |
| almacen_consignatarios | `actualizado_por_id` | usuarios |
| almacen_consignatarios | `creado_por_id` | usuarios |
| almacen_consignatarios | `estado_id` | estados |
| almacen_despachos | `actualizado_por_id` | usuarios |
| almacen_despachos | `creado_por_id` | usuarios |
| almacen_despachos | `estado_id` | estados |
| almacen_despachos | `factura_id` | almacen_facturas |
| almacen_despachos_corrections | `padre_id` | almacen_despachos |
| almacen_despachos_linea_allocations | `padre_id` | almacen_despachos |
| almacen_despachos_linea_allocations | `wr_id` | almacen_inventory_documentos |
| almacen_despachos_return_events | `padre_id` | almacen_despachos |
| almacen_despacho_loaded_piezas | `actualizado_por_id` | usuarios |
| almacen_despacho_loaded_piezas | `codigo_barras_id` | almacen_despacho_loaded_piezas |
| almacen_despacho_loaded_piezas | `creado_por_id` | usuarios |
| almacen_despacho_loaded_piezas | `despacho_id` | almacen_despachos |
| almacen_despacho_loaded_piezas | `estado_id` | estados |
| almacen_despacho_loaded_piezas | `wr_id` | almacen_inventory_documentos |
| almacen_despacho_loaded_piezas | `wr_linea_id` | otros_sub_lineas |
| almacen_facturacion_cargos | `actualizado_por_id` | usuarios |
| almacen_facturacion_cargos | `cliente_id` | almacen_clientes |
| almacen_facturacion_cargos | `creado_por_id` | usuarios |
| almacen_facturacion_cargos | `estado_id` | estados |
| almacen_facturacion_cargos | `factura_id` | almacen_facturas |
| almacen_facturacion_cargos | `tarifa_id` | almacen_tarifa_tarifario |
| almacen_facturacion_profiles | `actualizado_por_id` | usuarios |
| almacen_facturacion_profiles | `cliente_id` | almacen_clientes |
| almacen_facturacion_profiles | `creado_por_id` | usuarios |
| almacen_facturacion_profiles | `estado_id` | estados |
| almacen_facturacion_profiles_contactos | `padre_id` | almacen_facturacion_profiles |
| almacen_facturas | `actualizado_por_id` | usuarios |
| almacen_facturas | `cliente_id` | almacen_clientes |
| almacen_facturas | `creado_por_id` | usuarios |
| almacen_facturas | `despacho_id` | almacen_despachos |
| almacen_facturas | `estado_id` | estados |
| almacen_facturas | `origen_creado_por_id` | acceso_roles |
| almacen_facturas | `profile_id` | almacen_facturacion_profiles |
| almacen_facturas_cargos | `id_id` | almacen_facturacion_cargos |
| almacen_facturas_cargos | `padre_id` | almacen_facturas |
| almacen_facturas_cargos | `tarifa_id` | almacen_tarifa_tarifario |
| almacen_inventory_documentos | `actualizado_por_id` | usuarios |
| almacen_inventory_documentos | `cliente_id` | almacen_cliente_facturacion_config |
| almacen_inventory_documentos | `creado_por_id` | usuarios |
| almacen_inventory_documentos | `estado_id` | estados |
| almacen_inventory_documentos | `wr_id` | almacen_inventory_documentos |
| almacen_inventory_documentos_archive | `actualizado_por_id` | usuarios |
| almacen_inventory_documentos_archive | `cliente_id` | almacen_cliente_facturacion_config |
| almacen_inventory_documentos_archive | `creado_por_id` | usuarios |
| almacen_inventory_documentos_archive | `estado_id` | estados |
| almacen_inventory_documentos_archive | `id_id` | almacen_inventory_documentos_archive |
| almacen_inventory_documentos_archive | `merged_into_doc_id` | almacen_inventory_documentos |
| almacen_inventory_documentos_archive | `original_doc_id` | almacen_inventory_documentos_archive |
| almacen_inventory_documentos_archive | `wr_id` | almacen_inventory_documentos |
| almacen_inventory_documentos_archive_archivos | `padre_id` | almacen_inventory_documentos_archive |
| almacen_inventory_documentos_archive_comentarios | `padre_id` | almacen_inventory_documentos_archive |
| almacen_inventory_documentos_archivos | `padre_id` | almacen_inventory_documentos |
| almacen_inventory_documentos_comentarios | `padre_id` | almacen_inventory_documentos |
| almacen_inventory_doc_bitacoras | `actualizado_por_id` | usuarios |
| almacen_inventory_doc_bitacoras | `creado_por_id` | usuarios |
| almacen_inventory_doc_bitacoras | `estado_id` | estados |
| almacen_inventory_doc_bitacoras | `vuelo_id` | aereo_vuelos_firebase |
| almacen_recibos | `actualizado_por_id` | usuarios |
| almacen_recibos | `booked_por_id` | acceso_usuario_roles |
| almacen_recibos | `creado_por_id` | usuarios |
| almacen_recibos | `estado_id` | estados |
| almacen_recibos | `merged_into_id` | almacen_inventory_documentos |
| almacen_skid_entregas | `actualizado_por_id` | usuarios |
| almacen_skid_entregas | `cliente_id` | clientes_firebase |
| almacen_skid_entregas | `creado_por_id` | usuarios |
| almacen_skid_entregas | `estado_id` | estados |
| almacen_skid_entregas | `origen_actualizado_por_id` | acceso_roles |
| almacen_skid_mensual | `actualizado_por_id` | usuarios |
| almacen_skid_mensual | `cliente_id` | clientes_firebase |
| almacen_skid_mensual | `creado_por_id` | usuarios |
| almacen_skid_mensual | `estado_id` | estados |
| almacen_tarifa_tarifario | `actualizado_por_id` | usuarios |
| almacen_tarifa_tarifario | `creado_por_id` | usuarios |
| almacen_tarifa_tarifario | `estado_id` | estados |
| auditoria_movimientos | `usuario_id` | usuarios |
| av_almacen_recibos | `actualizado_por_id` | usuarios |
| av_almacen_recibos | `confirmed_por_id` | acceso_roles |
| av_almacen_recibos | `creado_por_id` | usuarios |
| av_almacen_recibos | `estado_id` | estados |
| av_almacen_recibos | `subido_por_id` | acceso_roles |
| av_almacen_recibos_lineas | `padre_id` | av_almacen_recibos |
| av_armado_ulds | `actualizado_por_id` | usuarios |
| av_armado_ulds | `creado_por_id` | usuarios |
| av_armado_ulds | `estado_id` | estados |
| av_awb_bitacoras | `actualizado_por_id` | usuarios |
| av_awb_bitacoras | `creado_por_id` | usuarios |
| av_awb_bitacoras | `estado_id` | estados |
| av_config | `actualizado_por_id` | usuarios |
| av_config | `creado_por_id` | usuarios |
| av_config | `estado_id` | estados |
| av_config_features | `padre_id` | av_config |
| av_entrega_ordenes | `actualizado_por_id` | usuarios |
| av_entrega_ordenes | `creado_por_id` | usuarios |
| av_entrega_ordenes | `estado_id` | estados |
| av_entrega_ordenes | `seguimiento_id` | transp_entrega_seguimiento |
| av_facturacion_clientes | `actualizado_por_id` | usuarios |
| av_facturacion_clientes | `creado_por_id` | usuarios |
| av_facturacion_clientes | `estado_id` | estados |
| av_facturacion_config | `actualizado_por_id` | usuarios |
| av_facturacion_config | `creado_por_id` | usuarios |
| av_facturacion_config | `estado_id` | estados |
| av_facturacion_config_brackets | `padre_id` | av_facturacion_config |
| av_facturacion_config_contactos | `padre_id` | av_facturacion_config |
| av_facturas | `actualizado_por_id` | usuarios |
| av_facturas | `creado_por_id` | usuarios |
| av_facturas | `estado_id` | estados |
| av_facturas | `vuelo_id` | av_vuelos |
| av_facturas_lineas | `padre_id` | av_facturas |
| av_facturas_manual_cargos | `padre_id` | av_facturas |
| av_facturas_vuelos | `padre_id` | av_facturas |
| av_manifiesto_checks | `actualizado_por_id` | usuarios |
| av_manifiesto_checks | `creado_por_id` | usuarios |
| av_manifiesto_checks | `estado_id` | estados |
| av_manifiesto_checks_flagged_keywords | `padre_id` | av_manifiesto_checks |
| av_manual_cargos | `actualizado_por_id` | usuarios |
| av_manual_cargos | `creado_por_id` | usuarios |
| av_manual_cargos | `estado_id` | estados |
| av_manual_cargos | `origen_creado_por_id` | acceso_roles |
| av_manual_cargos | `vuelo_id` | av_vuelos |
| av_mercancia_peligrosa_dictionary | `actualizado_por_id` | usuarios |
| av_mercancia_peligrosa_dictionary | `creado_por_id` | usuarios |
| av_mercancia_peligrosa_dictionary | `estado_id` | estados |
| av_mercancia_peligrosa_dictionary_keywords | `padre_id` | av_mercancia_peligrosa_dictionary |
| av_pallet_tags | `actualizado_por_id` | usuarios |
| av_pallet_tags | `creado_por_id` | usuarios |
| av_pallet_tags | `duplicate_of_id` | av_pallet_tags |
| av_pallet_tags | `estado_id` | estados |
| av_pallet_tags | `vuelo_id` | av_vuelos |
| av_pallet_tags_lineas | `padre_id` | av_pallet_tags |
| av_physical_piezas | `actualizado_por_id` | usuarios |
| av_physical_piezas | `creado_por_id` | usuarios |
| av_physical_piezas | `estado_id` | estados |
| av_physical_piezas | `uld_id` | av_armado_ulds |
| av_physical_piezas | `wr_id` | av_almacen_recibos |
| av_tampa_cargo_facturas | `actualizado_por_id` | usuarios |
| av_tampa_cargo_facturas | `creado_por_id` | usuarios |
| av_tampa_cargo_facturas | `estado_id` | estados |
| av_tampa_cargo_facturas | `origen_creado_por_id` | acceso_roles |
| av_tampa_cargo_factura_lineas | `actualizado_por_id` | usuarios |
| av_tampa_cargo_factura_lineas | `creado_por_id` | usuarios |
| av_tampa_cargo_factura_lineas | `estado_id` | estados |
| av_tampa_cargo_factura_lineas | `factura_id` | av_tampa_cargo_facturas |
| av_vuelos | `actualizado_por_id` | usuarios |
| av_vuelos | `armado_por_id` | acceso_roles |
| av_vuelos | `av_sincronizacion_fuente_id` | kpi_meta |
| av_vuelos | `creado_por_id` | usuarios |
| av_vuelos | `estado_id` | estados |
| av_vuelos_notas | `padre_id` | av_vuelos |
| av_vuelo_awbs | `actualizado_por_id` | usuarios |
| av_vuelo_awbs | `av_sincronizacion_fuente_id` | kpi_meta |
| av_vuelo_awbs | `creado_por_id` | usuarios |
| av_vuelo_awbs | `estado_id` | estados |
| av_vuelo_awbs | `scr_corregido_por_id` | acceso_roles |
| av_vuelo_awbs | `vuelo_id` | av_vuelos |
| av_vuelo_awbs_doc_extra_archivos | `padre_id` | av_vuelo_awbs |
| av_vuelo_awbs_scr_certificados | `id_id` | screening_awb_screenings |
| av_vuelo_awbs_scr_certificados | `padre_id` | av_vuelo_awbs |
| bodega_clientes | `actualizado_por_id` | usuarios |
| bodega_clientes | `creado_por_id` | usuarios |
| bodega_clientes | `estado_id` | estados |
| bodega_clientes_correo_recipients | `padre_id` | bodega_clientes |
| bodega_cliente_tarifa_excepciones | `actualizado_por_id` | usuarios |
| bodega_cliente_tarifa_excepciones | `cliente_id` | bodega_clientes |
| bodega_cliente_tarifa_excepciones | `creado_por_id` | usuarios |
| bodega_cliente_tarifa_excepciones | `estado_id` | estados |
| bodega_cliente_tarifa_excepciones | `tarifa_id` | bodega_tarifa_tarifario |
| bodega_entrega_ordenes | `actualizado_por_id` | usuarios |
| bodega_entrega_ordenes | `cliente_id` | bodega_clientes |
| bodega_entrega_ordenes | `creado_por_id` | usuarios |
| bodega_entrega_ordenes | `estado_id` | estados |
| bodega_entrega_ordenes | `seguimiento_id` | bodega_entrega_seguimiento |
| bodega_entrega_seguimiento | `actualizado_por_id` | usuarios |
| bodega_entrega_seguimiento | `cliente_id` | bodega_clientes |
| bodega_entrega_seguimiento | `creado_por_id` | usuarios |
| bodega_entrega_seguimiento | `estado_id` | estados |
| bodega_facturacion_cargos | `actualizado_por_id` | usuarios |
| bodega_facturacion_cargos | `cliente_id` | bodega_clientes |
| bodega_facturacion_cargos | `creado_por_id` | usuarios |
| bodega_facturacion_cargos | `estado_id` | estados |
| bodega_facturacion_cargos | `tarifa_id` | bodega_tarifa_tarifario |
| bodega_facturacion_cargos | `wr_id` | almacen_recibos |
| bodega_facturas | `actualizado_por_id` | usuarios |
| bodega_facturas | `cliente_id` | bodega_clientes |
| bodega_facturas | `creado_por_id` | usuarios |
| bodega_facturas | `estado_id` | estados |
| bodega_facturas | `resealed_por_id` | acceso_roles |
| bodega_facturas_cargos | `padre_id` | bodega_facturas |
| bodega_facturas_change_bitacora | `padre_id` | bodega_facturas |
| bodega_facturas_change_bitacora | `por_id` | acceso_roles |
| bodega_inspeccion_bitacoras | `actualizado_por_id` | usuarios |
| bodega_inspeccion_bitacoras | `creado_por_id` | usuarios |
| bodega_inspeccion_bitacoras | `estado_id` | estados |
| bodega_ordenes | `actualizado_por_id` | usuarios |
| bodega_ordenes | `cliente_id` | bodega_clientes |
| bodega_ordenes | `creado_por_id` | usuarios |
| bodega_ordenes | `do_id` | bodega_entrega_ordenes |
| bodega_ordenes | `estado_id` | estados |
| bodega_ordenes | `wr_id` | almacen_recibos |
| bodega_ordenes_cargo_lineas | `padre_id` | bodega_ordenes |
| bodega_ordenes_desarmado_awbs | `padre_id` | bodega_ordenes |
| bodega_ordenes_documentos | `padre_id` | bodega_ordenes |
| bodega_ordenes_servicio_items | `do_id` | bodega_entrega_ordenes |
| bodega_ordenes_servicio_items | `inspeccion_bitacora_id` | bodega_inspeccion_bitacoras |
| bodega_ordenes_servicio_items | `padre_id` | bodega_ordenes |
| bodega_ordenes_servicio_items | `tarifa_id` | bodega_tarifa_tarifario |
| bodega_ordenes_transport_servicios | `padre_id` | bodega_ordenes |
| bodega_ordenes_transport_servicios | `tarifa_id` | bodega_tarifa_tarifario |
| bodega_ordenes_wr_servicios | `padre_id` | bodega_ordenes |
| bodega_ordenes_wr_servicios | `tarifa_id` | bodega_tarifa_tarifario |
| bodega_tarifa_tarifario | `actualizado_por_id` | usuarios |
| bodega_tarifa_tarifario | `creado_por_id` | usuarios |
| bodega_tarifa_tarifario | `estado_id` | estados |
| clientes | `actualizado_por_id` | usuarios |
| clientes | `creado_por_id` | usuarios |
| clientes | `estado_id` | estados |
| clientes_firebase | `actualizado_por_id` | usuarios |
| clientes_firebase | `creado_por_id` | usuarios |
| clientes_firebase | `estado_id` | estados |
| clientes_firebase | `registro_principal_id` | clientes |
| clientes_firebase_contactos | `padre_id` | clientes_firebase |
| cliente_contactos | `actualizado_por_id` | usuarios |
| cliente_contactos | `cliente_id` | clientes |
| cliente_contactos | `creado_por_id` | usuarios |
| cliente_contactos | `estado_id` | estados |
| cliente_direcciones | `actualizado_por_id` | usuarios |
| cliente_direcciones | `cliente_id` | clientes |
| cliente_direcciones | `creado_por_id` | usuarios |
| cliente_direcciones | `estado_id` | estados |
| correcciones | `revierte_id` | correcciones |
| correcciones | `usuario_id` | usuarios |
| documentos | `actualizado_por_id` | usuarios |
| documentos | `creado_por_id` | usuarios |
| documentos | `estado_id` | estados |
| estados | `actualizado_por_id` | usuarios |
| estados | `creado_por_id` | usuarios |
| estado_transiciones | `actualizado_por_id` | usuarios |
| estado_transiciones | `creado_por_id` | usuarios |
| estado_transiciones | `estado_destino_id` | estados |
| estado_transiciones | `estado_origen_id` | estados |
| fact_cargos | `actualizado_por_id` | usuarios |
| fact_cargos | `booking_id` | aereo_bookings_firebase |
| fact_cargos | `cliente_id` | clientes_firebase |
| fact_cargos | `creado_por_id` | usuarios |
| fact_cargos | `estado_id` | estados |
| fact_cargos | `factura_id` | fact_facturas |
| fact_cargos | `freight_excepcion_id` | fact_freight_tarifa_excepciones |
| fact_cargos | `freight_tarifa_id` | fact_freight_tarifas |
| fact_cargos | `minimo_waived_por_id` | acceso_roles |
| fact_cargos | `tarifa_ajustado_por_id` | acceso_roles |
| fact_cargos | `tarifa_id` | fact_tarifa_tarifario |
| fact_cliente_notices | `actualizado_por_id` | usuarios |
| fact_cliente_notices | `creado_por_id` | usuarios |
| fact_cliente_notices | `estado_id` | estados |
| fact_cliente_notices | `origen_actualizado_por_id` | acceso_roles |
| fact_credito_notas | `actualizado_por_id` | usuarios |
| fact_credito_notas | `creado_por_id` | usuarios |
| fact_credito_notas | `estado_id` | estados |
| fact_credito_notas | `factura_id` | fact_facturas |
| fact_facturas | `actualizado_por_id` | usuarios |
| fact_facturas | `cliente_id` | clientes_firebase |
| fact_facturas | `creado_por_id` | usuarios |
| fact_facturas | `estado_id` | estados |
| fact_facturas | `facturacion_review_dismissed_por_id` | acceso_roles |
| fact_facturas | `origen_creado_por_id` | acceso_roles |
| fact_facturas_facturacion_review_details | `padre_id` | fact_facturas |
| fact_facturas_redondeo_flete | `padre_id` | fact_facturas |
| fact_facturas_redondeo_flete | `tarifa_manual_por_id` | acceso_roles |
| fact_freight_tarifas | `actualizado_por_id` | usuarios |
| fact_freight_tarifas | `creado_por_id` | usuarios |
| fact_freight_tarifas | `estado_id` | estados |
| fact_freight_tarifas | `origen_actualizado_por_id` | acceso_roles |
| fact_freight_tarifas | `origen_creado_por_id` | acceso_roles |
| fact_freight_tarifa_excepciones | `actualizado_por_id` | usuarios |
| fact_freight_tarifa_excepciones | `cliente_id` | clientes_firebase |
| fact_freight_tarifa_excepciones | `creado_por_id` | usuarios |
| fact_freight_tarifa_excepciones | `estado_id` | estados |
| fact_freight_tarifa_excepciones | `tarifa_id` | fact_freight_tarifas |
| fact_freight_tarifa_historial | `actualizado_por_id` | usuarios |
| fact_freight_tarifa_historial | `cliente_id` | clientes_firebase |
| fact_freight_tarifa_historial | `creado_por_id` | usuarios |
| fact_freight_tarifa_historial | `estado_id` | estados |
| fact_freight_tarifa_historial | `excepcion_id` | fact_freight_tarifa_excepciones |
| fact_freight_tarifa_historial | `por_id` | acceso_roles |
| fact_freight_tarifa_historial | `por_uid_id` | acceso_usuario_roles |
| fact_freight_tarifa_historial_cambios | `padre_id` | fact_freight_tarifa_historial |
| fact_profiles | `actualizado_por_id` | usuarios |
| fact_profiles | `cliente_id` | integ_hoja_sincronizacion_configs |
| fact_profiles | `creado_por_id` | usuarios |
| fact_profiles | `estado_id` | estados |
| fact_profiles_automatico_cargos | `padre_id` | fact_profiles |
| fact_tarifa_cierre | `actualizado_por_id` | usuarios |
| fact_tarifa_cierre | `cliente_id` | clientes_firebase |
| fact_tarifa_cierre | `creado_por_id` | usuarios |
| fact_tarifa_cierre | `estado_id` | estados |
| fact_tarifa_cierre | `por_id` | acceso_roles |
| fact_tarifa_cierre | `vuelo_id` | aereo_vuelos_firebase |
| fact_tarifa_cliente_excepciones | `actualizado_por_id` | usuarios |
| fact_tarifa_cliente_excepciones | `cliente_id` | clientes_firebase |
| fact_tarifa_cliente_excepciones | `creado_por_id` | usuarios |
| fact_tarifa_cliente_excepciones | `estado_id` | estados |
| fact_tarifa_tarifario | `actualizado_por_id` | usuarios |
| fact_tarifa_tarifario | `creado_por_id` | usuarios |
| fact_tarifa_tarifario | `estado_id` | estados |
| historial_estados | `estado_anterior_id` | estados |
| historial_estados | `estado_nuevo_id` | estados |
| historial_estados | `usuario_id` | usuarios |
| integ_airfreight_iac_config | `actualizado_por_id` | usuarios |
| integ_airfreight_iac_config | `creado_por_id` | usuarios |
| integ_airfreight_iac_config | `estado_id` | estados |
| integ_airfreight_iac_config | `origen_actualizado_por_id` | acceso_roles |
| integ_airfreight_iac_config_aerolinea_accounts | `padre_id` | integ_airfreight_iac_config |
| integ_airfreight_iac_config_authorized_reps | `padre_id` | integ_airfreight_iac_config |
| integ_hoja_sincronizacion_alertas | `actualizado_por_id` | usuarios |
| integ_hoja_sincronizacion_alertas | `cliente_id` | integ_hoja_sincronizacion_configs |
| integ_hoja_sincronizacion_alertas | `creado_por_id` | usuarios |
| integ_hoja_sincronizacion_alertas | `estado_id` | estados |
| integ_hoja_sincronizacion_alertas_diffs | `padre_id` | integ_hoja_sincronizacion_alertas |
| integ_hoja_sincronizacion_configs | `actualizado_por_id` | usuarios |
| integ_hoja_sincronizacion_configs | `cliente_id` | integ_hoja_sincronizacion_configs |
| integ_hoja_sincronizacion_configs | `creado_por_id` | usuarios |
| integ_hoja_sincronizacion_configs | `estado_id` | estados |
| integ_hoja_sincronizacion_corridas | `actualizado_por_id` | usuarios |
| integ_hoja_sincronizacion_corridas | `cliente_id` | integ_hoja_sincronizacion_configs |
| integ_hoja_sincronizacion_corridas | `creado_por_id` | usuarios |
| integ_hoja_sincronizacion_corridas | `estado_id` | estados |
| integ_hoja_sincronizacion_corridas_escrituras | `padre_id` | integ_hoja_sincronizacion_corridas |
| integ_hoja_sincronizacion_corridas_tab_col_maps | `padre_id` | integ_hoja_sincronizacion_corridas |
| integ_hoja_sincronizacion_global | `actualizado_por_id` | usuarios |
| integ_hoja_sincronizacion_global | `creado_por_id` | usuarios |
| integ_hoja_sincronizacion_global | `estado_id` | estados |
| integ_hoja_sincronizacion_instantaneas | `actualizado_por_id` | usuarios |
| integ_hoja_sincronizacion_instantaneas | `cliente_id` | integ_hoja_sincronizacion_configs |
| integ_hoja_sincronizacion_instantaneas | `creado_por_id` | usuarios |
| integ_hoja_sincronizacion_instantaneas | `estado_id` | estados |
| integ_hoja_sincronizacion_pedidos | `actualizado_por_id` | usuarios |
| integ_hoja_sincronizacion_pedidos | `cliente_id` | integ_hoja_sincronizacion_configs |
| integ_hoja_sincronizacion_pedidos | `creado_por_id` | usuarios |
| integ_hoja_sincronizacion_pedidos | `estado_id` | estados |
| integ_hoja_sincronizacion_prueba_corridas | `actualizado_por_id` | usuarios |
| integ_hoja_sincronizacion_prueba_corridas | `cliente_id` | integ_hoja_sincronizacion_configs |
| integ_hoja_sincronizacion_prueba_corridas | `creado_por_id` | usuarios |
| integ_hoja_sincronizacion_prueba_corridas | `estado_id` | estados |
| integ_hoja_sincronizacion_prueba_corridas_16n8ce | `cliente_id` | integ_hoja_sincronizacion_configs |
| integ_hoja_sincronizacion_prueba_corridas_16n8ce | `padre_id` | integ_hoja_sincronizacion_prueba_corridas |
| integ_hoja_sincronizacion_prueba_corridas_avisos | `padre_id` | integ_hoja_sincronizacion_prueba_corridas |
| integ_hoja_sincronizacion_prueba_corridas_issues | `padre_id` | integ_hoja_sincronizacion_prueba_corridas |
| integ_hoja_sincronizacion_prueba_corridas_k1l9s8 | `padre_id` | integ_hoja_sincronizacion_prueba_corridas |
| integ_hoja_sincronizacion_vuelo_auditoria | `actualizado_por_id` | usuarios |
| integ_hoja_sincronizacion_vuelo_auditoria | `creado_por_id` | usuarios |
| integ_hoja_sincronizacion_vuelo_auditoria | `estado_id` | estados |
| integ_iac_config | `actualizado_por_id` | usuarios |
| integ_iac_config | `creado_por_id` | usuarios |
| integ_iac_config | `estado_id` | estados |
| integ_seguimiento_config | `actualizado_por_id` | usuarios |
| integ_seguimiento_config | `creado_por_id` | usuarios |
| integ_seguimiento_config | `estado_id` | estados |
| integ_seguimiento_config_ultimo_corrida_debug | `padre_id` | integ_seguimiento_config |
| integ_seguimiento_config_ultimo_corrida_errores | `padre_id` | integ_seguimiento_config |
| integ_transport_hoja_alertas | `actualizado_por_id` | usuarios |
| integ_transport_hoja_alertas | `called_por_id` | acceso_roles |
| integ_transport_hoja_alertas | `creado_por_id` | usuarios |
| integ_transport_hoja_alertas | `estado_id` | estados |
| integ_transport_hoja_config | `actualizado_por_id` | usuarios |
| integ_transport_hoja_config | `creado_por_id` | usuarios |
| integ_transport_hoja_config | `estado_id` | estados |
| integ_transport_hoja_corridas | `actualizado_por_id` | usuarios |
| integ_transport_hoja_corridas | `creado_por_id` | usuarios |
| integ_transport_hoja_corridas | `estado_id` | estados |
| integ_transport_hoja_global | `actualizado_por_id` | usuarios |
| integ_transport_hoja_global | `creado_por_id` | usuarios |
| integ_transport_hoja_global | `estado_id` | estados |
| integ_workspace_sincronizacion_corridas | `actualizado_por_id` | usuarios |
| integ_workspace_sincronizacion_corridas | `creado_por_id` | usuarios |
| integ_workspace_sincronizacion_corridas | `estado_id` | estados |
| integ_workspace_sincronizacion_corridas | `impersonando_id` | acceso_roles |
| kpi_costos_cargos | `actualizado_por_id` | usuarios |
| kpi_costos_cargos | `creado_por_id` | usuarios |
| kpi_costos_cargos | `estado_id` | estados |
| kpi_costos_cargos | `linea_id` | kpi_costos_lineas |
| kpi_costos_dia | `actualizado_por_id` | usuarios |
| kpi_costos_dia | `creado_por_id` | usuarios |
| kpi_costos_dia | `estado_id` | estados |
| kpi_costos_dia_manual | `cargo_id` | kpi_costos_cargos |
| kpi_costos_dia_manual | `linea_id` | kpi_costos_lineas |
| kpi_costos_dia_manual | `padre_id` | kpi_costos_dia |
| kpi_costos_lineas | `actualizado_por_id` | usuarios |
| kpi_costos_lineas | `creado_por_id` | usuarios |
| kpi_costos_lineas | `estado_id` | estados |
| kpi_costos_pedidos | `actualizado_por_id` | usuarios |
| kpi_costos_pedidos | `creado_por_id` | usuarios |
| kpi_costos_pedidos | `estado_id` | estados |
| kpi_guias | `actualizado_por_id` | usuarios |
| kpi_guias | `booking_id` | aereo_bookings_firebase |
| kpi_guias | `cliente_id` | clientes_firebase |
| kpi_guias | `creado_por_id` | usuarios |
| kpi_guias | `estado_id` | estados |
| kpi_guias | `fila_id` | kpi_guias |
| kpi_guias | `vuelo_id` | aereo_vuelos_firebase |
| kpi_hechos_recepcion | `actualizado_por_id` | usuarios |
| kpi_hechos_recepcion | `creado_por_id` | usuarios |
| kpi_hechos_recepcion | `estado_id` | estados |
| kpi_meta | `actualizado_por_id` | usuarios |
| kpi_meta | `creado_por_id` | usuarios |
| kpi_meta | `estado_id` | estados |
| kpi_metas | `actualizado_por_id` | usuarios |
| kpi_metas | `cliente_id` | integ_hoja_sincronizacion_configs |
| kpi_metas | `creado_por_id` | usuarios |
| kpi_metas | `estado_id` | estados |
| kpi_pedidos | `actualizado_por_id` | usuarios |
| kpi_pedidos | `creado_por_id` | usuarios |
| kpi_pedidos | `estado_id` | estados |
| mant_agente_estado | `actualizado_por_id` | usuarios |
| mant_agente_estado | `creado_por_id` | usuarios |
| mant_agente_estado | `estado_id` | estados |
| mant_almacen_reassign_bitacora | `actualizado_por_id` | usuarios |
| mant_almacen_reassign_bitacora | `creado_por_id` | usuarios |
| mant_almacen_reassign_bitacora | `estado_id` | estados |
| mant_crosscheck_informes | `actualizado_por_id` | usuarios |
| mant_crosscheck_informes | `cliente_id` | integ_hoja_sincronizacion_configs |
| mant_crosscheck_informes | `creado_por_id` | usuarios |
| mant_crosscheck_informes | `estado_id` | estados |
| mant_crosscheck_informes_facturacion_no_factura | `padre_id` | mant_crosscheck_informes |
| mant_crosscheck_informes_no_facturacion | `padre_id` | mant_crosscheck_informes |
| mant_crosscheck_informes_vuelo_mismatches | `invoiceid_id` | fact_facturas |
| mant_crosscheck_informes_vuelo_mismatches | `padre_id` | mant_crosscheck_informes |
| mant_deletion_bitacora | `actualizado_por_id` | usuarios |
| mant_deletion_bitacora | `creado_por_id` | usuarios |
| mant_deletion_bitacora | `estado_id` | estados |
| mant_deletion_bitacora | `por_id` | acceso_roles |
| mant_deletion_bitacora | `vuelo_id` | aereo_vuelos_firebase |
| mant_deletion_bitacora_cargos | `padre_id` | mant_deletion_bitacora |
| mant_deletion_bitacora_no_tocados_por_est_qm8zam | `id_id` | bodega_facturacion_cargos |
| mant_deletion_bitacora_no_tocados_por_est_qm8zam | `padre_id` | mant_deletion_bitacora |
| mant_metricas_diario | `actualizado_por_id` | usuarios |
| mant_metricas_diario | `creado_por_id` | usuarios |
| mant_metricas_diario | `estado_id` | estados |
| mant_metricas_diario_metricas | `padre_id` | mant_metricas_diario |
| mant_respaldo_documentos | `actualizado_por_id` | usuarios |
| mant_respaldo_documentos | `cliente_id` | integ_hoja_sincronizacion_configs |
| mant_respaldo_documentos | `creado_por_id` | usuarios |
| mant_respaldo_documentos | `estado_id` | estados |
| mant_respaldo_documentos | `tomado_por_id` | acceso_roles |
| mant_respaldo_documentos_destinos | `padre_id` | mant_respaldo_documentos |
| mant_respaldo_documentos_guias | `padre_id` | mant_respaldo_documentos |
| mant_respaldo_express_linea | `actualizado_por_id` | usuarios |
| mant_respaldo_express_linea | `creado_por_id` | usuarios |
| mant_respaldo_express_linea | `estado_id` | estados |
| mant_uld_returns_correccion_bitacora | `actualizado_por_id` | usuarios |
| mant_uld_returns_correccion_bitacora | `called_por_id` | acceso_roles |
| mant_uld_returns_correccion_bitacora | `creado_por_id` | usuarios |
| mant_uld_returns_correccion_bitacora | `estado_id` | estados |
| mant_uld_returns_correccion_bitacora_detalle | `id_id` | uld_returns |
| mant_uld_returns_correccion_bitacora_detalle | `padre_id` | mant_uld_returns_correccion_bitacora |
| mant_uld_returns_correccion_bitacora_fren_1nmhwl | `id_id` | uld_returns |
| mant_uld_returns_correccion_bitacora_fren_1nmhwl | `padre_id` | mant_uld_returns_correccion_bitacora |
| mant_uld_returns_subido_en_bitacora | `actualizado_por_id` | usuarios |
| mant_uld_returns_subido_en_bitacora | `called_por_id` | acceso_roles |
| mant_uld_returns_subido_en_bitacora | `creado_por_id` | usuarios |
| mant_uld_returns_subido_en_bitacora | `estado_id` | estados |
| mant_uld_returns_subido_en_bitacora_fecha_11ca6p | `id_id` | uld_returns |
| mant_uld_returns_subido_en_bitacora_fecha_11ca6p | `padre_id` | mant_uld_returns_subido_en_bitacora |
| modulos | `actualizado_por_id` | usuarios |
| modulos | `creado_por_id` | usuarios |
| modulos | `estado_id` | estados |
| numeraciones | `actualizado_por_id` | usuarios |
| numeraciones | `creado_por_id` | usuarios |
| numeraciones | `estado_id` | estados |
| otros_sub_lineas | `actualizado_por_id` | usuarios |
| otros_sub_lineas | `creado_por_id` | usuarios |
| otros_sub_lineas | `estado_id` | estados |
| otros_sub_sku_lineas | `actualizado_por_id` | usuarios |
| otros_sub_sku_lineas | `creado_por_id` | usuarios |
| otros_sub_sku_lineas | `estado_id` | estados |
| parametros | `actualizado_por_id` | usuarios |
| parametros | `creado_por_id` | usuarios |
| parametros | `estado_id` | estados |
| permisos | `actualizado_por_id` | usuarios |
| permisos | `creado_por_id` | usuarios |
| permisos | `estado_id` | estados |
| permisos | `modulo_id` | modulos |
| personal_acciones | `actualizado_por_id` | usuarios |
| personal_acciones | `creado_por_id` | usuarios |
| personal_acciones | `estado_id` | estados |
| personal_acciones | `fichaje_id` | personal_fichajes |
| personal_acciones | `jefe_id` | acceso_usuario_roles |
| personal_acciones | `pallet_id` | personal_pallet_valor |
| personal_acciones | `por_uid_id` | acceso_usuario_roles |
| personal_acciones | `uld_id` | personal_pallet_valor |
| personal_aparatos | `actualizado_por_id` | usuarios |
| personal_aparatos | `creado_por_id` | usuarios |
| personal_aparatos | `estado_id` | estados |
| personal_bitacora | `actualizado_por_id` | usuarios |
| personal_bitacora | `creado_por_id` | usuarios |
| personal_bitacora | `estado_id` | estados |
| personal_bitacora | `fichaje_id` | personal_fichajes |
| personal_bitacora | `pallet_id` | personal_pallet_valor |
| personal_bitacora | `pendiente_id` | personal_fichajes |
| personal_bitacora | `reuso_de_id` | personal_pallet_valor |
| personal_bitacora | `uld_id` | personal_pallet_valor |
| personal_config | `actualizado_por_id` | usuarios |
| personal_config | `creado_por_id` | usuarios |
| personal_config | `estado_id` | estados |
| personal_config | `origen_actualizado_por_id` | acceso_roles |
| personal_config_categorias | `padre_id` | personal_config |
| personal_config_posiciones | `padre_id` | personal_config |
| personal_config_tipos | `padre_id` | personal_config |
| personal_fichajes | `actualizado_por_id` | usuarios |
| personal_fichajes | `aparato_id` | personal_aparatos |
| personal_fichajes | `creado_por_id` | usuarios |
| personal_fichajes | `estado_id` | estados |
| personal_fichajes | `jefe_id` | acceso_usuario_roles |
| personal_fichajes | `pendiente_id` | personal_fichajes |
| personal_fichajes_correcciones | `padre_id` | personal_fichajes |
| personal_fichajes_correcciones | `por_uid_id` | acceso_usuario_roles |
| personal_intentos | `actualizado_por_id` | usuarios |
| personal_intentos | `creado_por_id` | usuarios |
| personal_intentos | `estado_id` | estados |
| personal_pallets | `actualizado_por_id` | usuarios |
| personal_pallets | `creado_por_id` | usuarios |
| personal_pallets | `estado_id` | estados |
| personal_pallets | `jefe_id` | acceso_usuario_roles |
| personal_pallets | `reuso_de_id` | personal_pallet_valor |
| personal_pallets | `uld_id` | personal_pallet_valor |
| personal_pallets_correcciones | `padre_id` | personal_pallets |
| personal_pallets_correcciones | `por_uid_id` | acceso_usuario_roles |
| personal_pallet_valor | `actualizado_por_id` | usuarios |
| personal_pallet_valor | `creado_por_id` | usuarios |
| personal_pallet_valor | `estado_id` | estados |
| personal_pallet_valor | `jefe_id` | acceso_usuario_roles |
| personal_pallet_valor | `uld_id` | personal_pallet_valor |
| personal_pendientes | `actualizado_por_id` | usuarios |
| personal_pendientes | `creado_por_id` | usuarios |
| personal_pendientes | `entrada_id` | personal_fichajes |
| personal_pendientes | `estado_id` | estados |
| personal_pendientes | `jefe_id` | acceso_usuario_roles |
| personal_pendientes | `resuelto_por_uid_id` | acceso_usuario_roles |
| personal_pendientes | `salida_id` | personal_fichajes |
| personal_productividad_semanas | `actualizado_por_id` | usuarios |
| personal_productividad_semanas | `creado_por_id` | usuarios |
| personal_productividad_semanas | `estado_id` | estados |
| personal_productividad_semanas | `liquidada_por_uid_id` | acceso_usuario_roles |
| personal_productividad_semanas_emisiones | `padre_id` | personal_productividad_semanas |
| personal_productividad_semanas_emisiones | `por_uid_id` | acceso_usuario_roles |
| personal_productividad_semanas_filas | `padre_id` | personal_productividad_semanas |
| personal_quincenas | `actualizado_por_id` | usuarios |
| personal_quincenas | `creado_por_id` | usuarios |
| personal_quincenas | `estado_id` | estados |
| personal_quincenas | `liquidada_por_uid_id` | acceso_usuario_roles |
| personal_quincenas_emisiones | `padre_id` | personal_quincenas |
| personal_quincenas_emisiones | `por_uid_id` | acceso_usuario_roles |
| personal_quincenas_filas | `padre_id` | personal_quincenas |
| puntos_no_retorno | `actualizado_por_id` | usuarios |
| puntos_no_retorno | `creado_por_id` | usuarios |
| puntos_no_retorno | `estado_bloqueante_id` | estados |
| puntos_no_retorno | `estado_id` | estados |
| recuperaciones_clave | `usuario_id` | usuarios |
| roles | `actualizado_por_id` | usuarios |
| roles | `creado_por_id` | usuarios |
| roles | `estado_id` | estados |
| rol_permiso | `actualizado_por_id` | usuarios |
| rol_permiso | `creado_por_id` | usuarios |
| rol_permiso | `estado_id` | estados |
| rol_permiso | `permiso_id` | permisos |
| rol_permiso | `rol_id` | roles |
| screening_ajustes | `actualizado_por_id` | usuarios |
| screening_ajustes | `creado_por_id` | usuarios |
| screening_ajustes | `estado_id` | estados |
| screening_ajustes | `lock_corrida_id` | screening_awb_screening_corridas |
| screening_ajustes | `ultimo_corrida_id` | screening_awb_screening_corridas |
| screening_ajustes_screening_settings | `actualizado_por_id` | usuarios |
| screening_ajustes_screening_settings | `creado_por_id` | usuarios |
| screening_ajustes_screening_settings | `estado_id` | estados |
| screening_alertas | `actualizado_por_id` | usuarios |
| screening_alertas | `creado_por_id` | usuarios |
| screening_alertas | `estado_id` | estados |
| screening_alertas | `gmail_mensaje_id` | screening_correos |
| screening_alertas | `gmail_thread_id` | screening_correos |
| screening_alertas | `screening_id` | screening_awb_screenings |
| screening_alertas_certificado_pdfs | `padre_id` | screening_alertas |
| screening_alertas_options | `padre_id` | screening_alertas |
| screening_awb_screenings | `actualizado_por_id` | usuarios |
| screening_awb_screenings | `alerta_id` | screening_awb_screenings |
| screening_awb_screenings | `corrida_id` | screening_awb_screening_corridas |
| screening_awb_screenings | `creado_por_id` | usuarios |
| screening_awb_screenings | `duplicate_of_id` | screening_awb_screenings |
| screening_awb_screenings | `estado_id` | estados |
| screening_awb_screenings | `gmail_mensaje_id` | screening_correos |
| screening_awb_screenings | `manual_entry_id` | screening_awb_screening_manual |
| screening_awb_screenings | `subido_por_id` | acceso_roles |
| screening_awb_screenings | `upload_id` | screening_awb_screening_uploads |
| screening_awb_screenings_certificado_pdfs | `padre_id` | screening_awb_screenings |
| screening_awb_screening_corridas | `actualizado_por_id` | usuarios |
| screening_awb_screening_corridas | `corrida_id` | screening_awb_screening_corridas |
| screening_awb_screening_corridas | `creado_por_id` | usuarios |
| screening_awb_screening_corridas | `estado_id` | estados |
| screening_awb_screening_corridas_details | `duplicate_of_id` | screening_awb_screenings |
| screening_awb_screening_corridas_details | `id_id` | screening_awb_screenings |
| screening_awb_screening_corridas_details | `padre_id` | screening_awb_screening_corridas |
| screening_awb_screening_disparadores | `actualizado_por_id` | usuarios |
| screening_awb_screening_disparadores | `creado_por_id` | usuarios |
| screening_awb_screening_disparadores | `estado_id` | estados |
| screening_awb_screening_docs | `actualizado_por_id` | usuarios |
| screening_awb_screening_docs | `creado_por_id` | usuarios |
| screening_awb_screening_docs | `estado_id` | estados |
| screening_awb_screening_docs_archivos | `padre_id` | screening_awb_screening_docs |
| screening_awb_screening_manual | `actualizado_por_id` | usuarios |
| screening_awb_screening_manual | `creado_por_id` | usuarios |
| screening_awb_screening_manual | `estado_id` | estados |
| screening_awb_screening_manual | `screening_id` | screening_awb_screenings |
| screening_awb_screening_uploads | `actualizado_por_id` | usuarios |
| screening_awb_screening_uploads | `creado_por_id` | usuarios |
| screening_awb_screening_uploads | `estado_id` | estados |
| screening_awb_screening_uploads_lineas | `duplicate_of_id` | screening_awb_screenings |
| screening_awb_screening_uploads_lineas | `padre_id` | screening_awb_screening_uploads |
| screening_certificados | `actualizado_por_id` | usuarios |
| screening_certificados | `creado_por_id` | usuarios |
| screening_certificados | `estado_id` | estados |
| screening_certificados | `vuelo_id` | av_vuelos |
| screening_certificados_uld_lineas | `padre_id` | screening_certificados |
| screening_correos | `actualizado_por_id` | usuarios |
| screening_correos | `corrida_id` | screening_awb_screening_corridas |
| screening_correos | `creado_por_id` | usuarios |
| screening_correos | `estado_id` | estados |
| screening_correos | `gmail_mensaje_id` | screening_correos |
| screening_correos_certificado_pdfs | `padre_id` | screening_correos |
| screening_disparadores | `actualizado_por_id` | usuarios |
| screening_disparadores | `creado_por_id` | usuarios |
| screening_disparadores | `estado_id` | estados |
| screening_dryrun | `actualizado_por_id` | usuarios |
| screening_dryrun | `creado_por_id` | usuarios |
| screening_dryrun | `estado_id` | estados |
| screening_dryrun_diag | `padre_id` | screening_dryrun |
| screening_dryrun_escrituras | `padre_id` | screening_dryrun |
| screening_events | `actualizado_por_id` | usuarios |
| screening_events | `creado_por_id` | usuarios |
| screening_events | `estado_id` | estados |
| screening_k9_config | `actualizado_por_id` | usuarios |
| screening_k9_config | `creado_por_id` | usuarios |
| screening_k9_config | `estado_id` | estados |
| screening_k9_config | `origen_actualizado_por_id` | acceso_roles |
| screening_k9_config_historial_tarifas | `padre_id` | screening_k9_config |
| screening_k9_config_preset | `padre_id` | screening_k9_config |
| screening_k9_dias | `actualizado_por_id` | usuarios |
| screening_k9_dias | `creado_por_id` | usuarios |
| screening_k9_dias | `envio_envio_id` | screening_k9_envios |
| screening_k9_dias | `estado_id` | estados |
| screening_k9_dias_bloques | `padre_id` | screening_k9_dias |
| screening_k9_dias_cambios_enviados | `envio_id` | screening_k9_envios |
| screening_k9_dias_cambios_enviados | `padre_id` | screening_k9_dias |
| screening_k9_dias_correcciones | `padre_id` | screening_k9_dias |
| screening_k9_dias_plan | `padre_id` | screening_k9_dias |
| screening_k9_dias_ultimo_enviado | `padre_id` | screening_k9_dias |
| screening_k9_dias_ultimo_enviado_bloques | `padre_id` | screening_k9_dias |
| screening_k9_envios | `actualizado_por_id` | usuarios |
| screening_k9_envios | `creado_por_id` | usuarios |
| screening_k9_envios | `estado_id` | estados |
| screening_k9_facturas | `actualizado_por_id` | usuarios |
| screening_k9_facturas | `creado_por_id` | usuarios |
| screening_k9_facturas | `duplicada_de_id` | screening_k9_facturas |
| screening_k9_facturas | `espera_correccion_por_id` | acceso_roles |
| screening_k9_facturas | `estado_id` | estados |
| screening_k9_facturas | `revisada_por_id` | acceso_roles |
| screening_k9_facturas | `subida_por_id` | acceso_roles |
| screening_k9_facturas_lineas | `padre_id` | screening_k9_facturas |
| transp_chofer_cola | `actualizado_por_id` | usuarios |
| transp_chofer_cola | `creado_por_id` | usuarios |
| transp_chofer_cola | `estado_id` | estados |
| transp_chofer_cola | `proveedor_id` | transp_proveedores_vendors |
| transp_config | `actualizado_por_id` | usuarios |
| transp_config | `creado_por_id` | usuarios |
| transp_config | `estado_id` | estados |
| transp_entrega_ordenes | `actualizado_por_id` | usuarios |
| transp_entrega_ordenes | `creado_por_id` | usuarios |
| transp_entrega_ordenes | `estado_id` | estados |
| transp_entrega_ordenes_awb_entries | `booking_id` | aereo_bookings_firebase |
| transp_entrega_ordenes_awb_entries | `cliente_id` | clientes_firebase |
| transp_entrega_ordenes_awb_entries | `padre_id` | transp_entrega_ordenes |
| transp_entrega_seguimiento | `actualizado_por_id` | usuarios |
| transp_entrega_seguimiento | `creado_por_id` | usuarios |
| transp_entrega_seguimiento | `estado_id` | estados |
| transp_entrega_seguimiento | `proveedor_id` | transp_proveedores_vendors |
| transp_facturas | `actualizado_por_id` | usuarios |
| transp_facturas | `aplica_a_id` | transp_facturas |
| transp_facturas | `creado_por_id` | usuarios |
| transp_facturas | `duplicada_de_id` | transp_facturas |
| transp_facturas | `espera_correccion_por_id` | acceso_roles |
| transp_facturas | `estado_id` | estados |
| transp_facturas | `fecha_corregida_por_id` | acceso_roles |
| transp_facturas | `reemplazada_por_id` | transp_facturas |
| transp_facturas | `reemplaza_a_id` | transp_facturas |
| transp_facturas | `revisada_por_id` | acceso_roles |
| transp_facturas | `subida_por_id` | acceso_roles |
| transp_facturas_lineas | `padre_id` | transp_facturas |
| transp_hechos_entrega | `actualizado_por_id` | usuarios |
| transp_hechos_entrega | `creado_por_id` | usuarios |
| transp_hechos_entrega | `do_numero_id` | transp_hechos_entrega |
| transp_hechos_entrega | `estado_id` | estados |
| transp_hechos_entrega | `id_id` | transp_hechos_entrega |
| transp_hechos_entrega | `tarifa_id` | transp_tarifas |
| transp_hechos_recogida | `actualizado_por_id` | usuarios |
| transp_hechos_recogida | `creado_por_id` | usuarios |
| transp_hechos_recogida | `estado_id` | estados |
| transp_hechos_recogida | `id_id` | aereo_recepciones_firebase |
| transp_hechos_recogida | `tarifa_id` | transp_tarifas |
| transp_horarios | `actualizado_por_id` | usuarios |
| transp_horarios | `creado_por_id` | usuarios |
| transp_horarios | `estado_id` | estados |
| transp_kpi_dia | `actualizado_por_id` | usuarios |
| transp_kpi_dia | `creado_por_id` | usuarios |
| transp_kpi_dia | `estado_id` | estados |
| transp_kpi_dia | `semana_cot_tarifa_id` | transp_tarifas |
| transp_meta | `actualizado_por_id` | usuarios |
| transp_meta | `creado_por_id` | usuarios |
| transp_meta | `estado_id` | estados |
| transp_pedidos | `actualizado_por_id` | usuarios |
| transp_pedidos | `creado_por_id` | usuarios |
| transp_pedidos | `estado_id` | estados |
| transp_pedidos | `por_id` | acceso_roles |
| transp_pedidos | `resultado_por_id` | acceso_roles |
| transp_proveedores | `actualizado_por_id` | usuarios |
| transp_proveedores | `creado_por_id` | usuarios |
| transp_proveedores | `estado_id` | estados |
| transp_proveedores_vendors | `actualizado_por_id` | usuarios |
| transp_proveedores_vendors | `creado_por_id` | usuarios |
| transp_proveedores_vendors | `estado_id` | estados |
| transp_proveedor_handling_exclusiones | `actualizado_por_id` | usuarios |
| transp_proveedor_handling_exclusiones | `creado_por_id` | usuarios |
| transp_proveedor_handling_exclusiones | `estado_id` | estados |
| transp_proveedor_handling_exclusiones | `origen_creado_por_id` | acceso_roles |
| transp_proveedor_usuarios | `actualizado_por_id` | usuarios |
| transp_proveedor_usuarios | `creado_por_id` | usuarios |
| transp_proveedor_usuarios | `estado_id` | estados |
| transp_proveedor_usuarios | `proveedor_id` | transp_proveedores_vendors |
| transp_proveedor_usuarios | `uid_id` | acceso_usuario_roles |
| transp_tarifas | `actualizado_por_id` | usuarios |
| transp_tarifas | `creado_por_id` | usuarios |
| transp_tarifas | `estado_id` | estados |
| transp_ts_config | `actualizado_por_id` | usuarios |
| transp_ts_config | `creado_por_id` | usuarios |
| transp_ts_config | `estado_id` | estados |
| transp_ts_config | `origen_actualizado_por_id` | acceso_roles |
| transp_ts_dias | `actualizado_por_id` | usuarios |
| transp_ts_dias | `creado_por_id` | usuarios |
| transp_ts_dias | `estado_id` | estados |
| transp_ts_dias_cambios_enviados | `envio_id` | transp_ts_envios |
| transp_ts_dias_cambios_enviados | `padre_id` | transp_ts_dias |
| transp_ts_dias_cambios_enviados | `por_id` | acceso_roles |
| transp_ts_dias_camiones | `padre_id` | transp_ts_dias |
| transp_ts_dias_llegadas | `anulada_por_id` | acceso_roles |
| transp_ts_dias_llegadas | `padre_id` | transp_ts_dias |
| transp_ts_dias_llegadas | `por_id` | acceso_roles |
| transp_ts_dias_plan | `padre_id` | transp_ts_dias |
| transp_ts_dias_ultimo_enviado | `padre_id` | transp_ts_dias |
| transp_ts_envios | `actualizado_por_id` | usuarios |
| transp_ts_envios | `creado_por_id` | usuarios |
| transp_ts_envios | `estado_id` | estados |
| transp_ts_envios_correos | `padre_id` | transp_ts_envios |
| transp_ts_llegadas | `actualizado_por_id` | usuarios |
| transp_ts_llegadas | `creado_por_id` | usuarios |
| transp_ts_llegadas | `estado_id` | estados |
| transp_ts_llegadas | `por_id` | acceso_roles |
| transp_ts_publico | `actualizado_por_id` | usuarios |
| transp_ts_publico | `creado_por_id` | usuarios |
| transp_ts_publico | `estado_id` | estados |
| uld_armado_ulds | `actualizado_por_id` | usuarios |
| uld_armado_ulds | `av_fuente_vuelo_id` | av_vuelos |
| uld_armado_ulds | `creado_por_id` | usuarios |
| uld_armado_ulds | `estado_id` | estados |
| uld_armado_ulds_av_lineas | `padre_id` | uld_armado_ulds |
| uld_kpi_posiciones | `actualizado_por_id` | usuarios |
| uld_kpi_posiciones | `cliente_id` | clientes_firebase |
| uld_kpi_posiciones | `creado_por_id` | usuarios |
| uld_kpi_posiciones | `estado_id` | estados |
| uld_kpi_posiciones | `uld_id` | uld_armado_ulds |
| uld_kpi_posiciones | `vuelo_id` | aereo_vuelos_firebase |
| uld_kpi_posiciones_guias | `padre_id` | uld_kpi_posiciones |
| uld_manual_entries | `actualizado_por_id` | usuarios |
| uld_manual_entries | `creado_por_id` | usuarios |
| uld_manual_entries | `estado_id` | estados |
| uld_returns | `actualizado_por_id` | usuarios |
| uld_returns | `creado_por_id` | usuarios |
| uld_returns | `declared_total_origen_por_id` | acceso_roles |
| uld_returns | `estado_id` | estados |
| uld_return_documentos | `actualizado_por_id` | usuarios |
| uld_return_documentos | `creado_por_id` | usuarios |
| uld_return_documentos | `estado_id` | estados |
| uld_tipos | `actualizado_por_id` | usuarios |
| uld_tipos | `creado_por_id` | usuarios |
| uld_tipos | `estado_id` | estados |
| usuarios | `actualizado_por_id` | usuarios |
| usuarios | `cliente_id` | clientes |
| usuarios | `creado_por_id` | usuarios |
| usuarios | `estado_id` | estados |
| usuario_rol | `actualizado_por_id` | usuarios |
| usuario_rol | `creado_por_id` | usuarios |
| usuario_rol | `estado_id` | estados |
| usuario_rol | `rol_id` | roles |
| usuario_rol | `usuario_id` | usuarios |

## 4. Unicidades (reglas que la base hace cumplir)

| Tabla | Índice único | Columnas |
|---|---|---|
| acceso_api_auditoria_bitacora | uq_0pr24rn | id_origen |
| acceso_config | uq_0vgb8co | id_origen |
| acceso_mcl_usuario_actions | uq_0x78duz | id_origen |
| acceso_roles | uq_0ot4jhh | id_origen |
| acceso_usuario_roles | uq_1qj0eos | id_origen |
| aereo_awb_almacen_notas | uq_1d8m48s | id_origen |
| aereo_awb_entrega_estado | uq_0ud8klw | id_origen |
| aereo_bookings_firebase | uq_19iig4u | id_origen |
| aereo_bultos | aereo_bultos_unico_por_recepcion | recepcion_id,numero_pieza |
| aereo_bultos_firebase | uq_19b8p8n | id_origen |
| aereo_clientes_config | aereo_clientes_config_cliente_id_unique | cliente_id |
| aereo_destinos | uq_17aawrf | id_origen |
| aereo_embarcadores_consignatarios | uq_0ym07f3 | id_origen |
| aereo_guias | aereo_guias_unica_por_booking | booking_id,awb_normalizado |
| aereo_holds_firebase | uq_1qsx7k8 | id_origen |
| aereo_inv_af_guias | uq_0z3vfix | id_origen |
| aereo_inv_guias | uq_0nx4ta9 | id_origen |
| aereo_manifiestos | uq_1fcp7ek | id_origen |
| aereo_planes | uq_0xl2rdv | id_origen |
| aereo_recepciones_firebase | uq_1ieuzm0 | id_origen |
| aereo_retiro_ordenes | uq_06nf0q2 | id_origen |
| aereo_retiro_vocab | uq_1kif3cn | id_origen |
| aereo_splits | uq_0xszkcn | id_origen |
| aereo_split_escaneos | uq_0o1r3ns | id_origen |
| aereo_tipos_booking | aereo_tipos_booking_codigo_unique | codigo |
| aereo_tipos_carga | aereo_tipos_carga_codigo_unique | codigo |
| aereo_vuelos | aereo_vuelos_unico | aerolinea_id,numero_vuelo,salida_programada |
| aereo_vuelos_firebase | uq_12np0aq | id_origen |
| aerolineas | aerolineas_codigo_iata_unique | codigo_iata |
| aerolineas | aerolineas_prefijo_awb_unique | prefijo_awb |
| aeropuertos | aeropuertos_codigo_iata_unique | codigo_iata |
| almacen_almacenaje_alertas | uq_199f8bb | id_origen |
| almacen_almacenaje_alerta_corridas | uq_1u5zh54 | id_origen |
| almacen_clientes | uq_13b87gc | id_origen |
| almacen_cliente_facturacion_config | uq_11gfla0 | id_origen |
| almacen_cliente_facturacion_tarifas | uq_0t6vxig | id_origen |
| almacen_consignatarios | uq_0t7uhpt | id_origen |
| almacen_despachos | uq_1yuojmv | id_origen |
| almacen_despacho_loaded_piezas | uq_179wljb | id_origen |
| almacen_facturacion_cargos | uq_1wgm116 | id_origen |
| almacen_facturacion_profiles | uq_1wz6q15 | id_origen |
| almacen_facturas | uq_1dvw59y | id_origen |
| almacen_inventory_documentos | uq_1lc7i9h | id_origen |
| almacen_inventory_documentos_archive | uq_1cmfm3s | id_origen |
| almacen_inventory_doc_bitacoras | uq_09rxdtv | id_origen |
| almacen_recibos | uq_07fkxm8 | id_origen |
| almacen_skid_entregas | uq_0egbixw | id_origen |
| almacen_skid_mensual | uq_1ye0zxw | id_origen |
| almacen_tarifa_tarifario | uq_0ve6mqg | id_origen |
| av_almacen_recibos | uq_04u92vs | id_origen |
| av_armado_ulds | uq_0mkrd9k | id_origen |
| av_awb_bitacoras | uq_0x5r9p0 | id_origen |
| av_config | uq_0qys86f | id_origen |
| av_entrega_ordenes | uq_0jaryxk | id_origen |
| av_facturacion_clientes | uq_1lh1zds | id_origen |
| av_facturacion_config | uq_1dwzm4l | id_origen |
| av_facturas | uq_1nhy22w | id_origen |
| av_manifiesto_checks | uq_0m5f9ce | id_origen |
| av_manual_cargos | uq_00bk7cz | id_origen |
| av_mercancia_peligrosa_dictionary | uq_1fki5ao | id_origen |
| av_pallet_tags | uq_1ydtqab | id_origen |
| av_physical_piezas | uq_12v9ljn | id_origen |
| av_tampa_cargo_facturas | uq_0v5t3mh | id_origen |
| av_tampa_cargo_factura_lineas | uq_1wm3qfd | id_origen |
| av_vuelos | uq_134w3p7 | id_origen |
| av_vuelo_awbs | uq_16ri0z4 | id_origen |
| bodega_clientes | uq_1j550xr | id_origen |
| bodega_cliente_tarifa_excepciones | uq_02cadcj | id_origen |
| bodega_entrega_ordenes | uq_0qh43et | id_origen |
| bodega_entrega_seguimiento | uq_1jx8848 | id_origen |
| bodega_facturacion_cargos | uq_1w8bpyx | id_origen |
| bodega_facturas | uq_01pq779 | id_origen |
| bodega_inspeccion_bitacoras | uq_122swdw | id_origen |
| bodega_ordenes | uq_1x33jsk | id_origen |
| bodega_tarifa_tarifario | uq_1ptn1nf | id_origen |
| clientes | clientes_codigo_unique | codigo |
| clientes_firebase | uq_09vof6g | id_origen |
| documentos | uq_documentos_version | documentable_type,documentable_id,tipo,version |
| estados | estados_entidad_codigo_unique | entidad,codigo |
| estado_transiciones | estado_transiciones_estado_origen_id_estado_destino_id_unique | estado_origen_id,estado_destino_id |
| fact_cargos | uq_0aesg3l | id_origen |
| fact_cliente_notices | uq_0m60l5s | id_origen |
| fact_credito_notas | uq_14ctey8 | id_origen |
| fact_facturas | uq_0l8kacv | id_origen |
| fact_freight_tarifas | uq_1hd2j1o | id_origen |
| fact_freight_tarifa_excepciones | uq_0wlvygm | id_origen |
| fact_freight_tarifa_historial | uq_01gv1rz | id_origen |
| fact_profiles | uq_0rn5rzm | id_origen |
| fact_tarifa_cierre | uq_1p0vkja | id_origen |
| fact_tarifa_cliente_excepciones | uq_1pnbend | id_origen |
| fact_tarifa_tarifario | uq_1w5ve2p | id_origen |
| failed_jobs | failed_jobs_uuid_unique | uuid |
| integ_airfreight_iac_config | uq_1s5sdw3 | id_origen |
| integ_hoja_sincronizacion_alertas | uq_1qzew7a | id_origen |
| integ_hoja_sincronizacion_configs | uq_0vl1tnn | id_origen |
| integ_hoja_sincronizacion_corridas | uq_0z5wk2x | id_origen |
| integ_hoja_sincronizacion_global | uq_165qek1 | id_origen |
| integ_hoja_sincronizacion_instantaneas | uq_0ua6ml5 | id_origen |
| integ_hoja_sincronizacion_pedidos | uq_0u15cey | id_origen |
| integ_hoja_sincronizacion_prueba_corridas | uq_0izzuuf | id_origen |
| integ_hoja_sincronizacion_vuelo_auditoria | uq_0vbhqoo | id_origen |
| integ_iac_config | uq_0h67591 | id_origen |
| integ_seguimiento_config | uq_0b4whlz | id_origen |
| integ_transport_hoja_alertas | uq_0yxdf88 | id_origen |
| integ_transport_hoja_config | uq_19npc3y | id_origen |
| integ_transport_hoja_corridas | uq_0d3rpdj | id_origen |
| integ_transport_hoja_global | uq_17beppr | id_origen |
| integ_workspace_sincronizacion_corridas | uq_0awbv28 | id_origen |
| kpi_costos_cargos | uq_1a3lu23 | id_origen |
| kpi_costos_dia | uq_1b514to | id_origen |
| kpi_costos_lineas | uq_1eh3ja4 | id_origen |
| kpi_costos_pedidos | uq_1hv1x7k | id_origen |
| kpi_guias | uq_1s4fsch | id_origen |
| kpi_hechos_recepcion | uq_1tgq547 | id_origen |
| kpi_meta | uq_0h089n9 | id_origen |
| kpi_metas | uq_1rzsgee | id_origen |
| kpi_pedidos | uq_11xngvc | id_origen |
| mant_agente_estado | uq_0ho5n3b | id_origen |
| mant_almacen_reassign_bitacora | uq_059oi8i | id_origen |
| mant_crosscheck_informes | uq_1nrylsc | id_origen |
| mant_deletion_bitacora | uq_1ubr286 | id_origen |
| mant_metricas_diario | uq_1mpwj7h | id_origen |
| mant_respaldo_documentos | uq_0rwhvxu | id_origen |
| mant_respaldo_express_linea | uq_02xkiqz | id_origen |
| mant_uld_returns_correccion_bitacora | uq_0kjxwbb | id_origen |
| mant_uld_returns_subido_en_bitacora | uq_0yztdic | id_origen |
| modulos | modulos_codigo_unique | codigo |
| numeraciones | numeraciones_codigo_unique | codigo |
| otros_sub_lineas | uq_1slpde0 | id_origen |
| otros_sub_sku_lineas | uq_134vcsa | id_origen |
| parametros | parametros_clave_unique | clave |
| permisos | permisos_codigo_unique | codigo |
| personal_acciones | uq_0xmyl6l | id_origen |
| personal_aparatos | uq_1fjcr3d | id_origen |
| personal_bitacora | uq_0d8fu2r | id_origen |
| personal_config | uq_0bgqz6w | id_origen |
| personal_fichajes | uq_1cmjggr | id_origen |
| personal_intentos | uq_0uu5g6q | id_origen |
| personal_pallets | uq_0642xip | id_origen |
| personal_pallet_valor | uq_0l1gzvf | id_origen |
| personal_pendientes | uq_1lm6xtp | id_origen |
| personal_productividad_semanas | uq_12m2dt3 | id_origen |
| personal_quincenas | uq_16ibsqj | id_origen |
| recuperaciones_clave | recuperaciones_clave_token_hash_unique | token_hash |
| roles | roles_codigo_unique | codigo |
| rol_permiso | rol_permiso_rol_id_permiso_id_unique | rol_id,permiso_id |
| screening_ajustes | uq_1d6r1i1 | id_origen |
| screening_ajustes_screening_settings | uq_1ya310w | id_origen |
| screening_alertas | uq_1eunlgq | id_origen |
| screening_awb_screenings | uq_1n7kmsi | id_origen |
| screening_awb_screening_corridas | uq_1r8atvh | id_origen |
| screening_awb_screening_disparadores | uq_096re65 | id_origen |
| screening_awb_screening_docs | uq_04t5h9x | id_origen |
| screening_awb_screening_manual | uq_1awcrdg | id_origen |
| screening_awb_screening_uploads | uq_1t3g0ri | id_origen |
| screening_certificados | uq_07knsei | id_origen |
| screening_correos | uq_1ubfzcz | id_origen |
| screening_disparadores | uq_0htp3id | id_origen |
| screening_dryrun | uq_0e4qpdc | id_origen |
| screening_events | uq_0dl3fxl | id_origen |
| screening_k9_config | uq_07olivl | id_origen |
| screening_k9_dias | uq_1a6qzfo | id_origen |
| screening_k9_envios | uq_08u1e1f | id_origen |
| screening_k9_facturas | uq_0eb3uym | id_origen |
| transp_chofer_cola | uq_00yjior | id_origen |
| transp_config | uq_1ky7g3e | id_origen |
| transp_entrega_ordenes | uq_1myhnqd | id_origen |
| transp_entrega_seguimiento | uq_0ysnltk | id_origen |
| transp_facturas | uq_1hlk5g5 | id_origen |
| transp_hechos_entrega | uq_1m9ixqz | id_origen |
| transp_hechos_recogida | uq_1tag4f9 | id_origen |
| transp_horarios | uq_0eph8ar | id_origen |
| transp_kpi_dia | uq_15e2p69 | id_origen |
| transp_meta | uq_0bjfsjx | id_origen |
| transp_pedidos | uq_0wp8a0g | id_origen |
| transp_proveedores | uq_0k1ld44 | id_origen |
| transp_proveedores_vendors | uq_1ainlos | id_origen |
| transp_proveedor_handling_exclusiones | uq_0k5f1br | id_origen |
| transp_proveedor_usuarios | uq_0q831x4 | id_origen |
| transp_tarifas | uq_18vby0a | id_origen |
| transp_ts_config | uq_1a08ksi | id_origen |
| transp_ts_dias | uq_1gt4xmf | id_origen |
| transp_ts_envios | uq_1dpwnnk | id_origen |
| transp_ts_llegadas | uq_10zfp8d | id_origen |
| transp_ts_publico | uq_1b04s86 | id_origen |
| uld_armado_ulds | uq_0cxa7lu | id_origen |
| uld_kpi_posiciones | uq_19diq2a | id_origen |
| uld_manual_entries | uq_1eb0wvk | id_origen |
| uld_returns | uq_14ftun2 | id_origen |
| uld_return_documentos | uq_1dfvwjl | id_origen |
| uld_tipos | uq_1ejl2za | id_origen |
| usuarios | usuarios_email_unique | email |
| usuario_rol | usuario_rol_usuario_id_rol_id_unique | usuario_id,rol_id |

## 5. Restricciones CHECK (calidad de datos en la base)

| Tabla | Restricción | Condición |
|---|---|---|
| acceso_api_auditoria_bitacora | scopes | `json_valid(`scopes`)` |
| acceso_config | assignments | `json_valid(`assignments`)` |
| acceso_config | bond_alerta_dias | `json_valid(`bond_alerta_dias`)` |
| acceso_config | loc_alerta_dias | `json_valid(`loc_alerta_dias`)` |
| acceso_mcl_usuario_actions | usuario_roles_previo | `json_valid(`usuario_roles_previo`)` |
| acceso_usuario_roles | modulo_acceso | `json_valid(`modulo_acceso`)` |
| aereo_bookings_firebase | seguimiento_refs | `json_valid(`seguimiento_refs`)` |
| aereo_bookings_firebase | screening_events | `json_valid(`screening_events`)` |
| aereo_bookings_firebase | awb_numbers_normalized | `json_valid(`awb_numbers_normalized`)` |
| aereo_bookings_firebase | documentos | `json_valid(`documentos`)` |
| aereo_bookings_firebase | awb_lineas | `json_valid(`awb_lineas`)` |
| aereo_bookings_firebase | hoja_trace | `json_valid(`hoja_trace`)` |
| aereo_bookings_firebase | transport_edited_fields | `json_valid(`transport_edited_fields`)` |
| aereo_bookings_firebase | doc_screening_certificado | `json_valid(`doc_screening_certificado`)` |
| aereo_bookings_firebase | iac_awb | `json_valid(`iac_awb`)` |
| aereo_bookings_firebase | retiro_pedido_docs | `json_valid(`retiro_pedido_docs`)` |
| aereo_bookings_firebase_change_bitacora | cambios | `json_valid(`cambios`)` |
| aereo_bookings_firebase_change_bitacora | fields_changed | `json_valid(`fields_changed`)` |
| aereo_bultos | chk_bulto_pieza | ``numero_pieza` >= 1` |
| aereo_guias | chk_guia_pesos | ``peso_bruto_kg` >= 0 and `peso_cobrable_kg` >= 0` |
| aereo_guias | chk_guia_awb | ``awb_normalizado` regexp '^[0-9]{11}$'` |
| aereo_holds_firebase | hold_foto_historial | `json_valid(`hold_foto_historial`)` |
| aereo_inv_af_guias | busqueda | `json_valid(`busqueda`)` |
| aereo_inv_guias | busqueda | `json_valid(`busqueda`)` |
| aereo_planes | manual_vuelos | `json_valid(`manual_vuelos`)` |
| aereo_planes | personnel | `json_valid(`personnel`)` |
| aereo_retiro_vocab | campos | `json_valid(`campos`)` |
| aereo_retiro_vocab | guias | `json_valid(`guias`)` |
| aereo_splits | manual | `json_valid(`manual`)` |
| aereo_splits | scanned | `json_valid(`scanned`)` |
| aereo_vuelos | chk_vuelo_aeropuertos | ``origen_aeropuerto_id` <> `destino_aeropuerto_id`` |
| aereo_vuelos | chk_vuelo_corte | ``corte_documentos` is null or `corte_documentos` <= `salida_programada`` |
| aereo_vuelos_firebase | destinos | `json_valid(`destinos`)` |
| aereo_vuelos_firebase | doc_pallet_control | `json_valid(`doc_pallet_control`)` |
| aereo_vuelos_firebase | doc_distribucion | `json_valid(`doc_distribucion`)` |
| aereo_vuelos_firebase | doc_do_tsa_historial | `json_valid(`doc_do_tsa_historial`)` |
| aereo_vuelos_firebase | doc_manifesto_historial | `json_valid(`doc_manifesto_historial`)` |
| aereo_vuelos_firebase | doc_import_awb_historial | `json_valid(`doc_import_awb_historial`)` |
| aereo_vuelos_firebase_doc_distribucion_archivos | historial | `json_valid(`historial`)` |
| aereo_vuelos_firebase_doc_do_tsa_archivos | historial | `json_valid(`historial`)` |
| aereo_vuelos_firebase_doc_import_awb_archivos | historial | `json_valid(`historial`)` |
| aereo_vuelos_firebase_doc_manifesto_archivos | historial | `json_valid(`historial`)` |
| almacen_almacenaje_alertas | tiers_enviado | `json_valid(`tiers_enviado`)` |
| almacen_almacenaje_alertas | ultimo_enviado_hasta | `json_valid(`ultimo_enviado_hasta`)` |
| almacen_almacenaje_alerta_corridas | resultado | `json_valid(`resultado`)` |
| almacen_clientes | almacenaje_alerta_dias_bond | `json_valid(`almacenaje_alerta_dias_bond`)` |
| almacen_clientes | almacenaje_alerta_dias_loc | `json_valid(`almacenaje_alerta_dias_loc`)` |
| almacen_despachos | consignatarios | `json_valid(`consignatarios`)` |
| almacen_despachos | destinos | `json_valid(`destinos`)` |
| almacen_despachos | cliente_names | `json_valid(`cliente_names`)` |
| almacen_despachos | cliente_ids | `json_valid(`cliente_ids`)` |
| almacen_despachos | po_numbers | `json_valid(`po_numbers`)` |
| almacen_despachos | wr_ids | `json_valid(`wr_ids`)` |
| almacen_despachos | wr_numbers | `json_valid(`wr_numbers`)` |
| almacen_despachos | partial_wr_ids | `json_valid(`partial_wr_ids`)` |
| almacen_despachos | partial_load | `json_valid(`partial_load`)` |
| almacen_despachos | cargo_foto_urls | `json_valid(`cargo_foto_urls`)` |
| almacen_despachos_corrections | changes | `json_valid(`changes`)` |
| almacen_facturacion_profiles | destinos | `json_valid(`destinos`)` |
| almacen_facturas | contactos_correos | `json_valid(`contactos_correos`)` |
| almacen_facturas | cargo_ids | `json_valid(`cargo_ids`)` |
| almacen_facturas | change_bitacora | `json_valid(`change_bitacora`)` |
| almacen_inventory_documentos | ultimo_modificado_en | `json_valid(`ultimo_modificado_en`)` |
| almacen_inventory_documentos_archive | ultimo_modificado_en | `json_valid(`ultimo_modificado_en`)` |
| almacen_inventory_documentos_archive_comentarios | creado_en | `json_valid(`creado_en`)` |
| almacen_inventory_documentos_comentarios | creado_en | `json_valid(`creado_en`)` |
| almacen_inventory_doc_bitacoras | details | `json_valid(`details`)` |
| almacen_recibos | po_numbers_normalized | `json_valid(`po_numbers_normalized`)` |
| almacen_recibos | declared | `json_valid(`declared`)` |
| almacen_recibos | fulfills_prealerts | `json_valid(`fulfills_prealerts`)` |
| almacen_recibos | merged_desde | `json_valid(`merged_desde`)` |
| auditoria_movimientos | valores_anteriores | `json_valid(`valores_anteriores`)` |
| auditoria_movimientos | valores_nuevos | `json_valid(`valores_nuevos`)` |
| av_armado_ulds | awb_numbers | `json_valid(`awb_numbers`)` |
| av_config | matrix | `json_valid(`matrix`)` |
| av_entrega_ordenes | awb_numbers | `json_valid(`awb_numbers`)` |
| av_entrega_ordenes | uld_numbers | `json_valid(`uld_numbers`)` |
| av_entrega_ordenes | vuelo_ids | `json_valid(`vuelo_ids`)` |
| av_entrega_ordenes | vuelo_numbers | `json_valid(`vuelo_numbers`)` |
| av_facturas | bracket_desarmado | `json_valid(`bracket_desarmado`)` |
| av_facturas | previous_values | `json_valid(`previous_values`)` |
| av_manifiesto_checks | vuelo_corregido | `json_valid(`vuelo_corregido`)` |
| av_pallet_tags | unmatched_lineas | `json_valid(`unmatched_lineas`)` |
| av_pallet_tags | notas | `json_valid(`notas`)` |
| av_vuelos | doc_distribucion | `json_valid(`doc_distribucion`)` |
| av_vuelos | doc_pallet_control | `json_valid(`doc_pallet_control`)` |
| av_vuelo_awbs | mercancia_peligrosa_codes | `json_valid(`mercancia_peligrosa_codes`)` |
| av_vuelo_awbs | doc_consolidated_en | `json_valid(`doc_consolidated_en`)` |
| av_vuelo_awbs_scr_certificados | certificado_pdfs | `json_valid(`certificado_pdfs`)` |
| bodega_entrega_ordenes | uld_numbers | `json_valid(`uld_numbers`)` |
| bodega_entrega_ordenes | extra_stops | `json_valid(`extra_stops`)` |
| bodega_entrega_seguimiento | entrega_foto_urls | `json_valid(`entrega_foto_urls`)` |
| bodega_entrega_seguimiento | hitos_accepted_gps | `json_valid(`hitos_accepted_gps`)` |
| bodega_entrega_seguimiento | hitos_en_retiro_gps | `json_valid(`hitos_en_retiro_gps`)` |
| bodega_entrega_seguimiento | hitos_loaded_gps | `json_valid(`hitos_loaded_gps`)` |
| bodega_entrega_seguimiento | hitos_delivered_foto_urls | `json_valid(`hitos_delivered_foto_urls`)` |
| bodega_entrega_seguimiento | hitos_delivered_gps | `json_valid(`hitos_delivered_gps`)` |
| bodega_entrega_seguimiento | extra_stops | `json_valid(`extra_stops`)` |
| bodega_entrega_seguimiento | uld_numbers | `json_valid(`uld_numbers`)` |
| bodega_facturas | cargo_ids | `json_valid(`cargo_ids`)` |
| bodega_inspeccion_bitacoras | foto_urls | `json_valid(`foto_urls`)` |
| bodega_inspeccion_bitacoras | doc_urls | `json_valid(`doc_urls`)` |
| bodega_ordenes | uld_numbers | `json_valid(`uld_numbers`)` |
| bodega_ordenes | do_ids | `json_valid(`do_ids`)` |
| bodega_ordenes | extra_stops | `json_valid(`extra_stops`)` |
| clientes_firebase | facturacion | `json_valid(`facturacion`)` |
| clientes_firebase | notify_correos | `json_valid(`notify_correos`)` |
| clientes_firebase | skids | `json_valid(`skids`)` |
| fact_cargos | flete_desglose | `json_valid(`flete_desglose`)` |
| fact_facturas | cargo_ids | `json_valid(`cargo_ids`)` |
| fact_freight_tarifa_historial | antes | `json_valid(`antes`)` |
| fact_freight_tarifa_historial | despues | `json_valid(`despues`)` |
| fact_profiles | aerolinea_excepciones | `json_valid(`aerolinea_excepciones`)` |
| fact_profiles | habilitado_manual_tarifas | `json_valid(`habilitado_manual_tarifas`)` |
| fact_profiles | contactos | `json_valid(`contactos`)` |
| fact_tarifa_tarifario | cliente_excepciones | `json_valid(`cliente_excepciones`)` |
| integ_airfreight_iac_config | iata_code | `json_valid(`iata_code`)` |
| integ_airfreight_iac_config | datos_adicionales | `json_valid(`datos_adicionales`)` |
| integ_hoja_sincronizacion_alertas | creado_en | `json_valid(`creado_en`)` |
| integ_hoja_sincronizacion_corridas | resumen | `json_valid(`resumen`)` |
| integ_hoja_sincronizacion_corridas | huerfanos | `json_valid(`huerfanos`)` |
| integ_hoja_sincronizacion_corridas | errores | `json_valid(`errores`)` |
| integ_hoja_sincronizacion_corridas_tab_col_maps | colmap | `json_valid(`colmap`)` |
| integ_hoja_sincronizacion_instantaneas | row_hashes | `json_valid(`row_hashes`)` |
| integ_hoja_sincronizacion_pedidos | resumen | `json_valid(`resumen`)` |
| integ_hoja_sincronizacion_prueba_corridas_16n8ce | awb_lineas | `json_valid(`awb_lineas`)` |
| integ_hoja_sincronizacion_prueba_corridas_16n8ce | trace | `json_valid(`trace`)` |
| integ_hoja_sincronizacion_prueba_corridas_issues | filas | `json_valid(`filas`)` |
| integ_hoja_sincronizacion_vuelo_auditoria | dest | `json_valid(`dest`)` |
| integ_iac_config | datos_adicionales | `json_valid(`datos_adicionales`)` |
| integ_transport_hoja_corridas | appended | `json_valid(`appended`)` |
| integ_transport_hoja_corridas | actualizado | `json_valid(`actualizado`)` |
| integ_transport_hoja_corridas | duplicates_found | `json_valid(`duplicates_found`)` |
| integ_transport_hoja_corridas | columns_unmapped | `json_valid(`columns_unmapped`)` |
| integ_transport_hoja_corridas | colmap_detected | `json_valid(`colmap_detected`)` |
| integ_transport_hoja_corridas | tabs_available | `json_valid(`tabs_available`)` |
| integ_transport_hoja_corridas | frozen_rows | `json_valid(`frozen_rows`)` |
| integ_transport_hoja_corridas | sample_writes | `json_valid(`sample_writes`)` |
| integ_transport_hoja_corridas | peso_muestra | `json_valid(`peso_muestra`)` |
| integ_transport_hoja_corridas | tipo_muestra | `json_valid(`tipo_muestra`)` |
| integ_transport_hoja_corridas | reasignadas | `json_valid(`reasignadas`)` |
| integ_transport_hoja_corridas | errores | `json_valid(`errores`)` |
| integ_workspace_sincronizacion_corridas | bajas | `json_valid(`bajas`)` |
| integ_workspace_sincronizacion_corridas | errores | `json_valid(`errores`)` |
| kpi_hechos_recepcion | gross_por_dia | `json_valid(`gross_por_dia`)` |
| kpi_hechos_recepcion | piezas_por_dia | `json_valid(`piezas_por_dia`)` |
| kpi_hechos_recepcion | dias | `json_valid(`dias`)` |
| mant_agente_estado | baselines | `json_valid(`baselines`)` |
| mant_agente_estado | completado_tasks | `json_valid(`completado_tasks`)` |
| mant_almacen_reassign_bitacora | booking_ids | `json_valid(`booking_ids`)` |
| mant_crosscheck_informes | awb_mismatches | `json_valid(`awb_mismatches`)` |
| mant_deletion_bitacora | data | `json_valid(`data`)` |
| mant_deletion_bitacora | usuario_roles | `json_valid(`usuario_roles`)` |
| mant_deletion_bitacora | creado_en | `json_valid(`creado_en`)` |
| mant_deletion_bitacora | guias | `json_valid(`guias`)` |
| mant_deletion_bitacora | booking | `json_valid(`booking`)` |
| mant_deletion_bitacora | instantanea | `json_valid(`instantanea`)` |
| mant_metricas_diario | metricas | `json_valid(`metricas`)` |
| mant_respaldo_documentos_guias | documentos | `json_valid(`documentos`)` |
| mant_respaldo_express_linea | documentos_doc_ccsf_archivos | `json_valid(`documentos_doc_ccsf_archivos`)` |
| mant_respaldo_express_linea | screening_events | `json_valid(`screening_events`)` |
| mant_uld_returns_correccion_bitacora_detalle | agregados | `json_valid(`agregados`)` |
| otros_sub_lineas | foto_urls | `json_valid(`foto_urls`)` |
| otros_sub_sku_lineas | foto_urls | `json_valid(`foto_urls`)` |
| personal_bitacora | antes | `json_valid(`antes`)` |
| personal_bitacora | despues | `json_valid(`despues`)` |
| personal_bitacora | ven_todos | `json_valid(`ven_todos`)` |
| personal_config | ven_todos | `json_valid(`ven_todos`)` |
| personal_config | redes_bodega | `json_valid(`redes_bodega`)` |
| personal_pallets | participantes | `json_valid(`participantes`)` |
| personal_pallets | fotos | `json_valid(`fotos`)` |
| personal_pallets | validacion | `json_valid(`validacion`)` |
| personal_productividad_semanas_filas | porsemana | `json_valid(`porsemana`)` |
| personal_quincenas | semanas | `json_valid(`semanas`)` |
| personal_quincenas_filas | porsemana | `json_valid(`porsemana`)` |
| screening_ajustes | mail_hasta | `json_valid(`mail_hasta`)` |
| screening_ajustes | mail_cc | `json_valid(`mail_cc`)` |
| screening_ajustes_screening_settings | phantom_k9_correos | `json_valid(`phantom_k9_correos`)` |
| screening_ajustes_screening_settings | mcl_alerta_correos | `json_valid(`mcl_alerta_correos`)` |
| screening_ajustes_screening_settings | ultimo_corrida_diag | `json_valid(`ultimo_corrida_diag`)` |
| screening_alertas | suggestion | `json_valid(`suggestion`)` |
| screening_alertas | mail | `json_valid(`mail`)` |
| screening_alertas_options | vuelos | `json_valid(`vuelos`)` |
| screening_awb_screenings | awb_doc_ids | `json_valid(`awb_doc_ids`)` |
| screening_awb_screenings | vuelo_ids | `json_valid(`vuelo_ids`)` |
| screening_awb_screening_corridas | errores | `json_valid(`errores`)` |
| screening_awb_screening_corridas | awbs_resynced_list | `json_valid(`awbs_resynced_list`)` |
| screening_awb_screening_corridas_details | vuelos | `json_valid(`vuelos`)` |
| screening_awb_screening_disparadores | resultado | `json_valid(`resultado`)` |
| screening_awb_screening_uploads_lineas | awb_doc_ids | `json_valid(`awb_doc_ids`)` |
| screening_awb_screening_uploads_lineas | vuelo_ids | `json_valid(`vuelo_ids`)` |
| screening_awb_screening_uploads_lineas | vuelos | `json_valid(`vuelos`)` |
| screening_certificados | extracted_uld_lineas | `json_valid(`extracted_uld_lineas`)` |
| screening_dryrun_escrituras | data | `json_valid(`data`)` |
| screening_events | extracted | `json_valid(`extracted`)` |
| screening_k9_config | alerta_para | `json_valid(`alerta_para`)` |
| screening_k9_config | phantom_para | `json_valid(`phantom_para`)` |
| screening_k9_config | cc_operaciones | `json_valid(`cc_operaciones`)` |
| screening_k9_config | accesos | `json_valid(`accesos`)` |
| screening_k9_config | phantom_facturacion | `json_valid(`phantom_facturacion`)` |
| screening_k9_dias | alerta_21 | `json_valid(`alerta_21`)` |
| screening_k9_dias_cambios_enviados | bloques | `json_valid(`bloques`)` |
| screening_k9_envios | cc | `json_valid(`cc`)` |
| screening_k9_envios | para | `json_valid(`para`)` |
| screening_k9_facturas | meses | `json_valid(`meses`)` |
| screening_k9_facturas | dudas | `json_valid(`dudas`)` |
| screening_k9_facturas | analisis | `json_valid(`analisis`)` |
| screening_k9_facturas_lineas | franjas | `json_valid(`franjas`)` |
| screening_k9_facturas_lineas | dudas | `json_valid(`dudas`)` |
| transp_entrega_ordenes | awb_claves | `json_valid(`awb_claves`)` |
| transp_entrega_ordenes | ulds_loaded | `json_valid(`ulds_loaded`)` |
| transp_entrega_ordenes_awb_entries | selected_hawb_indices | `json_valid(`selected_hawb_indices`)` |
| transp_entrega_seguimiento | corrections | `json_valid(`corrections`)` |
| transp_entrega_seguimiento | hitos_llegada_mcl_gps | `json_valid(`hitos_llegada_mcl_gps`)` |
| transp_entrega_seguimiento | hitos_camion_loaded_gps | `json_valid(`hitos_camion_loaded_gps`)` |
| transp_entrega_seguimiento | hitos_llegada_aerolinea_gps | `json_valid(`hitos_llegada_aerolinea_gps`)` |
| transp_entrega_seguimiento | hitos_gate_assigned_gps | `json_valid(`hitos_gate_assigned_gps`)` |
| transp_entrega_seguimiento | hitos_unload_inicio_gps | `json_valid(`hitos_unload_inicio_gps`)` |
| transp_entrega_seguimiento | hitos_unload_fin_gps | `json_valid(`hitos_unload_fin_gps`)` |
| transp_facturas | conciliacion | `json_valid(`conciliacion`)` |
| transp_facturas | meses | `json_valid(`meses`)` |
| transp_facturas | reparto | `json_valid(`reparto`)` |
| transp_facturas | reclamo | `json_valid(`reclamo`)` |
| transp_facturas | dudas | `json_valid(`dudas`)` |
| transp_facturas_lineas | guias | `json_valid(`guias`)` |
| transp_facturas_lineas | notas | `json_valid(`notas`)` |
| transp_facturas_lineas | dos | `json_valid(`dos`)` |
| transp_facturas_lineas | dudas | `json_valid(`dudas`)` |
| transp_kpi_dia | semana_cot_costo | `json_valid(`semana_cot_costo`)` |
| transp_proveedores | alias | `json_valid(`alias`)` |
| transp_tarifas | reglas | `json_valid(`reglas`)` |
| transp_ts_config | accesos | `json_valid(`accesos`)` |
| transp_ts_config | alerta_para | `json_valid(`alerta_para`)` |
| transp_ts_config | proveedores | `json_valid(`proveedores`)` |
| transp_ts_dias | envio | `json_valid(`envio`)` |
| transp_ts_dias | avisos_no_llegada | `json_valid(`avisos_no_llegada`)` |
| transp_ts_dias | alerta_22 | `json_valid(`alerta_22`)` |
| transp_ts_dias_cambios_enviados | correos | `json_valid(`correos`)` |
| transp_ts_dias_cambios_enviados | camiones | `json_valid(`camiones`)` |
| transp_ts_envios_correos | para | `json_valid(`para`)` |
| transp_ts_publico | proveedores | `json_valid(`proveedores`)` |
| uld_armado_ulds | awb_numbers | `json_valid(`awb_numbers`)` |
| uld_returns | uld_codes | `json_valid(`uld_codes`)` |
| uld_returns | pdf_all_codes | `json_valid(`pdf_all_codes`)` |
| uld_returns | correccion_auditoria | `json_valid(`correccion_auditoria`)` |
| uld_returns | lineas_manuales | `json_valid(`lineas_manuales`)` |
| uld_return_documentos | clientes | `json_valid(`clientes`)` |
| uld_return_documentos | uld_codes | `json_valid(`uld_codes`)` |

## 6. Columnas de cada tabla

<details><summary><strong>auditoria_movimientos</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| usuario_id | bigint(20) unsigned | sí | MUL |
| evento | varchar(30) | no | MUL |
| entidad | varchar(60) | no | MUL |
| entidad_id | bigint(20) unsigned | sí |  |
| valores_anteriores | longtext | sí |  |
| valores_nuevos | longtext | sí |  |
| motivo | varchar(255) | sí |  |
| direccion_ip | varchar(45) | sí |  |
| agente_usuario | varchar(255) | sí |  |
| ruta | varchar(255) | sí |  |
| created_at | timestamp(6) | no |  |

</details>

<details><summary><strong>correcciones</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| entidad | varchar(50) | no | MUL |
| registro_id | bigint(20) unsigned | no |  |
| campo | varchar(60) | no |  |
| valor_anterior | text | sí |  |
| valor_nuevo | text | sí |  |
| motivo | varchar(500) | no |  |
| usuario_id | bigint(20) unsigned | sí | MUL |
| revierte_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp(6) | no |  |

</details>

<details><summary><strong>estados</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| entidad | varchar(50) | no | MUL |
| codigo | varchar(40) | no |  |
| nombre | varchar(80) | no |  |
| descripcion | varchar(255) | sí |  |
| es_final | tinyint(1) | no |  |
| es_sistema | tinyint(1) | no |  |
| activo | tinyint(1) | no |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>estado_transiciones</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| entidad | varchar(50) | no | MUL |
| estado_origen_id | bigint(20) unsigned | no | MUL |
| estado_destino_id | bigint(20) unsigned | no | MUL |
| requiere_motivo | tinyint(1) | no |  |
| activa | tinyint(1) | no |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>historial_estados</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| entidad | varchar(50) | no | MUL |
| entidad_id | bigint(20) unsigned | no |  |
| estado_anterior_id | bigint(20) unsigned | sí | MUL |
| estado_nuevo_id | bigint(20) unsigned | no | MUL |
| usuario_id | bigint(20) unsigned | sí | MUL |
| motivo | varchar(255) | sí |  |
| created_at | timestamp(6) | no |  |

</details>

<details><summary><strong>puntos_no_retorno</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| entidad_objetivo | varchar(50) | no | MUL |
| entidad_estado | varchar(50) | no |  |
| estado_bloqueante_id | bigint(20) unsigned | no | MUL |
| campo | varchar(60) | sí |  |
| descripcion | varchar(255) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>modulos</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| codigo | varchar(40) | no | UNI |
| nombre | varchar(80) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>numeraciones</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| codigo | varchar(40) | no | UNI |
| nombre | varchar(80) | no |  |
| descripcion | varchar(255) | sí |  |
| prefijo | varchar(12) | no |  |
| longitud | tinyint(3) unsigned | no |  |
| siguiente_numero | bigint(20) unsigned | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>parametros</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| clave | varchar(80) | no | UNI |
| modulo | varchar(40) | no | MUL |
| nombre | varchar(120) | no |  |
| descripcion | varchar(255) | sí |  |
| tipo | varchar(12) | no |  |
| valor | varchar(255) | no |  |
| valor_defecto | varchar(255) | no |  |
| minimo | decimal(14,4) | sí |  |
| maximo | decimal(14,4) | sí |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>permisos</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| modulo_id | bigint(20) unsigned | no | MUL |
| codigo | varchar(120) | no | UNI |
| nombre | varchar(120) | no |  |
| externo | tinyint(1) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>recuperaciones_clave</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| usuario_id | bigint(20) unsigned | no | MUL |
| token_hash | char(64) | no | UNI |
| expira_en | timestamp | no |  |
| usada_en | timestamp | sí |  |
| ip_solicitud | varchar(45) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>roles</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| codigo | varchar(40) | no | UNI |
| nombre | varchar(80) | no |  |
| descripcion | varchar(255) | sí |  |
| ambito | varchar(10) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>rol_permiso</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| rol_id | bigint(20) unsigned | no | MUL |
| permiso_id | bigint(20) unsigned | no | MUL |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>usuarios</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| nombre | varchar(120) | no |  |
| email | varchar(160) | no | UNI |
| clave | varchar(255) | no |  |
| debe_cambiar_clave | tinyint(1) | no |  |
| clave_cambiada_en | timestamp | sí |  |
| intentos_fallidos | smallint(5) unsigned | no |  |
| recordar_token | varchar(100) | sí |  |
| ultimo_acceso_en | timestamp | sí |  |
| estado_id | bigint(20) unsigned | no | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>usuario_rol</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| usuario_id | bigint(20) unsigned | no | MUL |
| rol_id | bigint(20) unsigned | no | MUL |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>aerolineas</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| codigo_iata | varchar(3) | no | UNI |
| prefijo_awb | char(3) | sí | UNI |
| nombre | varchar(120) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>aeropuertos</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| codigo_iata | char(3) | no | UNI |
| nombre | varchar(160) | no |  |
| ciudad | varchar(120) | sí |  |
| pais_codigo | char(2) | sí |  |
| zona_horaria | varchar(64) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>clientes</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| codigo | varchar(30) | no | UNI |
| nombre | varchar(160) | no |  |
| razon_social | varchar(200) | sí |  |
| identificacion_fiscal | varchar(40) | sí |  |
| pais_codigo | char(2) | sí |  |
| plazo_pago_dias | smallint(5) unsigned | no |  |
| moneda | char(3) | no |  |
| notas | text | sí |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>cliente_contactos</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| cliente_id | bigint(20) unsigned | no | MUL |
| nombre | varchar(120) | no |  |
| cargo | varchar(80) | sí |  |
| tipo | varchar(20) | no |  |
| email | varchar(160) | sí |  |
| telefono | varchar(40) | sí |  |
| es_principal | tinyint(1) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>cliente_direcciones</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| cliente_id | bigint(20) unsigned | no | MUL |
| tipo | varchar(20) | no |  |
| linea1 | varchar(160) | no |  |
| linea2 | varchar(160) | sí |  |
| ciudad | varchar(80) | no |  |
| provincia_estado | varchar(80) | sí |  |
| codigo_postal | varchar(20) | sí |  |
| pais_codigo | char(2) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>aereo_awb_almacen_notas</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| forzado_en | datetime(3) | sí |  |
| forzado_por_id | bigint(20) unsigned | sí | MUL |
| entrega_forzada | tinyint(1) | sí |  |
| awb_id | bigint(20) unsigned | sí | MUL |
| actualizado_en | datetime(3) | sí |  |
| actualizado_por | varchar(44) | sí |  |
| nota | varchar(100) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_awb_almacen_notas_historial</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| accion | varchar(21) | sí |  |
| por_id | bigint(20) unsigned | sí | MUL |
| en | datetime(3) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_awb_entrega_estado</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| forzado_en | datetime(3) | sí |  |
| forzado_por | varchar(43) | sí |  |
| motivo_hueco | varchar(58) | sí |  |
| entrega_forzada | tinyint(1) | sí |  |
| awb_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_awb_entrega_estado_historial</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| accion | varchar(21) | sí |  |
| por | varchar(43) | sí |  |
| en | datetime(3) | sí |  |
| motivo | varchar(58) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_bookings</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| vuelo_id | bigint(20) unsigned | no | MUL |
| cliente_id | bigint(20) unsigned | no | MUL |
| tipo_booking_id | bigint(20) unsigned | no | MUL |
| referencia | varchar(60) | sí |  |
| observaciones | text | sí |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>aereo_bookings_firebase</strong> — 97 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| registro_principal_id | bigint(20) unsigned | sí | MUL |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| vuelo_numero | varchar(37) | sí |  |
| aerolinea | varchar(95) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(32) | sí |  |
| agente_nombre | varchar(20) | sí |  |
| estado | varchar(20) | sí |  |
| creado_por | varchar(45) | sí |  |
| creado_en | datetime(3) | sí |  |
| change_cantidad | int(11) | sí |  |
| modificado_seen | tinyint(1) | sí |  |
| destino_id | varchar(23) | sí |  |
| awb_2nd_leg | varchar(22) | sí |  |
| peso | double | sí |  |
| cobrable_peso | decimal(18,4) | sí |  |
| uld_tipo | varchar(56) | sí |  |
| bateria | tinyint(1) | sí |  |
| ddgg | tinyint(1) | sí |  |
| almacen_estado | varchar(20) | sí |  |
| is_ref_linea | tinyint(1) | sí |  |
| ready_for_retiro | datetime(3) | sí |  |
| awb_1st_leg | varchar(22) | sí |  |
| linea_numero | varchar(24) | sí |  |
| seguimiento_refs | longtext | sí |  |
| retiro_desde | varchar(38) | sí |  |
| ultimo_dia_free | datetime(3) | sí |  |
| hold | varchar(190) | sí |  |
| slacs | int(11) | sí |  |
| booking_tipo | varchar(20) | sí |  |
| screening_piezas_total | int(11) | sí |  |
| screening_estado | varchar(20) | sí |  |
| screening_events | longtext | sí |  |
| piezas | int(11) | sí |  |
| awb_numbers_normalized | longtext | sí |  |
| on_hand | tinyint(1) | sí |  |
| documentos | longtext | sí |  |
| awb_lineas | longtext | sí |  |
| mawb_numero | varchar(22) | sí |  |
| actualizado_por | varchar(43) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| hoja_trace | longtext | sí |  |
| verified_chw | double | sí |  |
| pos | varchar(20) | sí |  |
| transport_empresa | varchar(27) | sí |  |
| transport_edited_fields | longtext | sí |  |
| uld_aerolinea | varchar(27) | sí |  |
| retiro_requested | tinyint(1) | sí |  |
| doc_screening_certificado | longtext | sí |  |
| screening_details_mawb | varchar(22) | sí |  |
| screening_details_awb | varchar(22) | sí |  |
| screening_details_fecha | date | sí |  |
| screening_details_hora | varchar(20) | sí |  |
| screening_details_phantom_screener | varchar(93) | sí |  |
| screening_details_mcl_representante | varchar(28) | sí |  |
| screening_details_uld | varchar(60) | sí |  |
| screening_details_piezas | int(11) | sí |  |
| despachado | tinyint(1) | sí |  |
| despachado_por | varchar(45) | sí |  |
| despachado_en | datetime(3) | sí |  |
| drop_off_hora | datetime(3) | sí |  |
| split_desde | varchar(22) | sí |  |
| split | tinyint(1) | sí |  |
| iac_awb | longtext | sí |  |
| verified_chw_en | datetime(3) | sí |  |
| embarcador_nombre | varchar(97) | sí |  |
| consignatario_nombre | varchar(81) | sí |  |
| loc_bond | varchar(20) | sí |  |
| retiro_pedido_docs | longtext | sí |  |
| retiro_pedido_notas | varchar(39) | sí |  |
| retiro_docs_subido | tinyint(1) | sí |  |
| retiro_pedido_creado_en | datetime(3) | sí |  |
| retiro_pedido_contacto | varchar(27) | sí |  |
| retiro_pedido_telefono | varchar(190) | sí |  |
| retiro_pedido_ldf | date | sí |  |
| retiro_pedido_ready_fecha | date | sí |  |
| retiro_pedido_aerolinea | varchar(53) | sí |  |
| retiro_pedido_desde | varchar(42) | sí |  |
| offload_en | datetime(3) | sí |  |
| has_offload | tinyint(1) | sí |  |
| released_por_id | bigint(20) unsigned | sí | MUL |
| released_en | varchar(190) | sí |  |
| released | tinyint(1) | sí |  |
| retiro_pedido_processed | tinyint(1) | sí |  |
| retiro_pedido_hasta | varchar(20) | sí |  |
| cargo_tipo_excepcion | varchar(20) | sí |  |
| deliver_hasta | varchar(20) | sí |  |
| transport_only_seen | tinyint(1) | sí |  |
| servicio_tipo | varchar(26) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_bookings_firebase_auditoria_bitacora</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| action | varchar(23) | sí |  |
| detail | varchar(72) | sí |  |
| usuario | varchar(40) | sí |  |
| en | datetime(3) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_bookings_firebase_change_bitacora</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| en | datetime(3) | sí |  |
| por | varchar(43) | sí |  |
| cambios | longtext | sí |  |
| changed_en | datetime(3) | sí |  |
| changed_por | varchar(44) | sí |  |
| change_tipo | varchar(29) | sí |  |
| fields_changed | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_bookings_firebase_cut_pallets</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| pallet_no | varchar(20) | sí |  |
| piezas | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_bultos</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| recepcion_id | bigint(20) unsigned | no | MUL |
| numero_pieza | int(10) unsigned | no |  |
| codigo_barras | varchar(60) | sí |  |
| peso_kg | decimal(10,3) | sí |  |
| largo_cm | decimal(8,2) | sí |  |
| ancho_cm | decimal(8,2) | sí |  |
| alto_cm | decimal(8,2) | sí |  |
| tipo_embalaje | varchar(40) | sí |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>aereo_bultos_firebase</strong> — 31 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| registro_principal_id | bigint(20) unsigned | sí | MUL |
| doc_recepcion_id | bigint(20) unsigned | sí | MUL |
| doc_recepcion_id_origen | varchar(80) | sí |  |
| awb_numero | varchar(22) | sí |  |
| almacen_numero | varchar(20) | sí |  |
| pieza_numero | int(11) | sí |  |
| peso_kg | double | sí |  |
| largo_cm | double | sí |  |
| ancho_cm | double | sí |  |
| alto_cm | double | sí |  |
| vol_peso_kg | double | sí |  |
| embalaje_tipo | varchar(20) | sí |  |
| condicion | varchar(20) | sí |  |
| notas | varchar(32) | sí |  |
| codigo_barras | varchar(26) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(47) | sí |  |
| uld_id | bigint(20) unsigned | sí | MUL |
| awb_1st_leg | varchar(22) | sí |  |
| dist_comentario | varchar(35) | sí |  |
| awb_corregida_de | varchar(22) | sí |  |
| awb_corregida_en | datetime(3) | sí |  |
| awb_corregida_por_id | bigint(20) unsigned | sí | MUL |
| reparado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_clientes_config</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| cliente_id | bigint(20) unsigned | no | UNI |
| tipo_booking_defecto_id | bigint(20) unsigned | sí | MUL |
| modo_screening | varchar(20) | no |  |
| transporte_habilitado | tinyint(1) | no |  |
| solo_pedido_retiro | tinyint(1) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>aereo_destinos</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| code | varchar(20) | sí |  |
| nombre | varchar(20) | sí |  |
| activo | tinyint(1) | sí |  |
| sort_orden | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_embarcadores_consignatarios</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| tipo | varchar(20) | sí |  |
| cliente_nombre | varchar(32) | sí |  |
| full_nombre | text | sí |  |
| short_nombre | varchar(63) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_guias</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| booking_id | bigint(20) unsigned | no | MUL |
| awb_normalizado | char(11) | no | MUL |
| awb_origen_normalizado | char(11) | sí |  |
| piezas_declaradas | int(10) unsigned | no |  |
| peso_bruto_kg | decimal(12,3) | no |  |
| peso_cobrable_kg | decimal(12,3) | no |  |
| peso_cobrable_aprobado | tinyint(1) | no |  |
| tiene_mercancia_peligrosa | tinyint(1) | no |  |
| tiene_baterias_litio | tinyint(1) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>aereo_holds</strong> — 19 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| guia_id | bigint(20) unsigned | no | MUL |
| tiene_bolsa | tinyint(1) | no |  |
| tiene_caja | tinyint(1) | no |  |
| notas_cbp | text | sí |  |
| liberado_por | varchar(120) | sí |  |
| liberado_en | datetime | sí |  |
| instruccion | varchar(20) | sí |  |
| instruccion_por_id | bigint(20) unsigned | sí | MUL |
| instruccion_en | datetime | sí |  |
| vuelo_alterno_numero | varchar(30) | sí |  |
| vuelo_alterno_mawb | varchar(30) | sí |  |
| vuelo_alterno_awb | varchar(30) | sí |  |
| vuelo_alterno_fecha | datetime | sí |  |
| estado_id | bigint(20) unsigned | no | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_holds_firebase</strong> — 41 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| registro_principal_id | bigint(20) unsigned | sí | MUL |
| booking_id | bigint(20) unsigned | sí | MUL |
| booking_id_origen | varchar(80) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| vuelo_numero | varchar(30) | sí |  |
| vuelo_fecha | varchar(190) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(22) | sí |  |
| awb_numero | varchar(25) | sí |  |
| bolsa | varchar(29) | sí |  |
| box | varchar(26) | sí |  |
| creado_en | datetime(3) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| hold_foto_url | text | sí |  |
| hold_foto_nombre_archivo | varchar(46) | sí |  |
| hold_foto_version | int(11) | sí |  |
| hold_foto_subido_en | datetime(3) | sí |  |
| hold_foto_subido_por | varchar(46) | sí |  |
| hold_foto_modificado_seen | tinyint(1) | sí |  |
| hold_foto_historial | longtext | sí |  |
| estado | varchar(29) | sí |  |
| cbp_notas | varchar(20) | sí |  |
| cbp_released_por | varchar(43) | sí |  |
| cbp_released_en | datetime(3) | sí |  |
| cliente_documentos | varchar(190) | sí |  |
| fly_vuelo_numero | varchar(20) | sí |  |
| instruction_en | datetime(3) | sí |  |
| instruction | varchar(20) | sí |  |
| instruction_por_id | bigint(20) unsigned | sí | MUL |
| fly_vuelo_id | varchar(190) | sí |  |
| fly_mawb | varchar(20) | sí |  |
| fly_awb | varchar(20) | sí |  |
| fly_fecha_hora | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_inv_af_guias</strong> — 57 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| modulo | varchar(20) | sí |  |
| tipo | varchar(20) | sí |  |
| estado | varchar(20) | sí |  |
| en_bodega | tinyint(1) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente | varchar(71) | sí |  |
| awb_1st | varchar(29) | sí |  |
| awb_2nd | varchar(23) | sí |  |
| mawb | varchar(22) | sí |  |
| busqueda | longtext | sí |  |
| booking_tipo | varchar(20) | sí |  |
| docs_url | text | sí |  |
| pcs | int(11) | sí |  |
| gross | double | sí |  |
| chw | double | sí |  |
| mercancia_peligrosa | tinyint(1) | sí |  |
| baterias_litio | tinyint(1) | sí |  |
| scr_estado | varchar(20) | sí |  |
| scr_pcs | int(11) | sí |  |
| aerolinea | varchar(27) | sí |  |
| aerolinea_detalle | varchar(37) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_numero | varchar(27) | sí |  |
| etd | datetime(3) | sí |  |
| dest | varchar(20) | sí |  |
| recepcion_en | datetime(3) | sí |  |
| recepcion_tipo | varchar(20) | sí |  |
| recepcion_tipo_de | varchar(20) | sí |  |
| fechas_booking | datetime(3) | sí |  |
| fechas_documental | datetime(3) | sí |  |
| fechas_recibida | datetime(3) | sí |  |
| fechas_armado | datetime(3) | sí |  |
| fechas_despachada | datetime(3) | sí |  |
| fechas_entregada | datetime(3) | sí |  |
| fechas_parcial | datetime(3) | sí |  |
| ulds | int(11) | sí |  |
| ulds_con_do | int(11) | sí |  |
| ulds_entregados | int(11) | sí |  |
| do_numero | varchar(20) | sí |  |
| manual_estado | varchar(20) | sí |  |
| manual_por | varchar(44) | sí |  |
| manual_en | datetime(3) | sí |  |
| manual_estado_automatico | varchar(20) | sí |  |
| manual_origen | varchar(42) | sí |  |
| booking_id | bigint(20) unsigned | sí | MUL |
| av_vuelo_id | bigint(20) unsigned | sí | MUL |
| actualizado_en | datetime(3) | sí |  |
| af_rec_id | bigint(20) unsigned | sí | MUL |
| af_rec_id_origen | varchar(80) | sí |  |
| sin_do | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_inv_guias</strong> — 49 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| modulo | varchar(20) | sí |  |
| fuente | varchar(20) | sí |  |
| estado | varchar(20) | sí |  |
| en_bodega | tinyint(1) | sí |  |
| awb | varchar(23) | sí |  |
| awb_1st | varchar(29) | sí |  |
| busqueda | longtext | sí |  |
| ingreso | varchar(20) | sí |  |
| cliente | varchar(71) | sí |  |
| iac | varchar(71) | sí |  |
| pcs | int(11) | sí |  |
| gross | double | sí |  |
| chw | double | sí |  |
| mercancia_peligrosa | tinyint(1) | sí |  |
| baterias_litio | tinyint(1) | sí |  |
| docs_url | text | sí |  |
| scr_estado | varchar(20) | sí |  |
| scr_pcs | int(11) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| af_vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_numero | varchar(27) | sí |  |
| etd | datetime(3) | sí |  |
| dest | varchar(20) | sí |  |
| recepcion_en | datetime(3) | sí |  |
| fechas_booking | datetime(3) | sí |  |
| fechas_recibida | datetime(3) | sí |  |
| fechas_armado | datetime(3) | sí |  |
| fechas_parcial | datetime(3) | sí |  |
| fechas_despachada | datetime(3) | sí |  |
| fechas_documental | datetime(3) | sí |  |
| ulds | int(11) | sí |  |
| ulds_con_do | int(11) | sí |  |
| sin_do | tinyint(1) | sí |  |
| manual_estado_automatico | varchar(20) | sí |  |
| manual_por | varchar(44) | sí |  |
| manual_en | datetime(3) | sí |  |
| av_awb_id | bigint(20) unsigned | sí | MUL |
| af_booking_id | bigint(20) unsigned | sí | MUL |
| af_booking_id_origen | varchar(80) | sí |  |
| af_rec_id | bigint(20) unsigned | sí | MUL |
| af_rec_id_origen | varchar(80) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_manifiestos</strong> — 25 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| awb_numero | varchar(22) | sí |  |
| awb_normalized_id | bigint(20) unsigned | sí | MUL |
| booking_id | bigint(20) unsigned | sí | MUL |
| booking_id_origen | varchar(80) | sí |  |
| awb_index | int(11) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(27) | sí |  |
| fuente_archivo_url | text | sí |  |
| fuente_archivo_nombre_archivo | varchar(68) | sí |  |
| subido_por | varchar(43) | sí |  |
| subido_en | datetime(3) | sí |  |
| parse_estado | varchar(20) | sí |  |
| total_bolsas | int(11) | sí |  |
| total_packages | int(11) | sí |  |
| total_kg | decimal(18,4) | sí |  |
| piezas_declared | int(11) | sí |  |
| piezas_match | tinyint(1) | sí |  |
| version | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_manifiestos_bolsas</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| bolsa_id | varchar(26) | sí |  |
| paquetes | int(11) | sí |  |
| kg | double | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_planes</strong> — 31 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| fecha | date | sí |  |
| manual_vuelos | longtext | sí |  |
| personnel | longtext | sí |  |
| vuelo_planes_p39p3e5wjjnri8jrjct7_docs_ready | varchar(20) | sí |  |
| vuelo_planes_p39p3e5wjjnri8jrjct7_cia_transporte | varchar(20) | sí |  |
| vuelo_planes_p39p3e5wjjnri8jrjct7_horario_t_1h4kdk | varchar(20) | sí |  |
| vuelo_planes_p39p3e5wjjnri8jrjct7_comentarios | varchar(20) | sí |  |
| vuelo_planes_p39p3e5wjjnri8jrjct7_hora_prod_bodega | varchar(23) | sí |  |
| vuelo_planes_p39p3e5wjjnri8jrjct7_k9 | varchar(20) | sí |  |
| vuelo_planes_a0nnyy1j6prd8jo9do5p_docs_ready | varchar(20) | sí |  |
| vuelo_planes_a0nnyy1j6prd8jo9do5p_hora_prod_bodega | varchar(21) | sí |  |
| vuelo_planes_a0nnyy1j6prd8jo9do5p_horario_t_avvfg0 | varchar(20) | sí |  |
| vuelo_planes_a0nnyy1j6prd8jo9do5p_comentarios | varchar(20) | sí |  |
| vuelo_planes_a0nnyy1j6prd8jo9do5p_k9 | varchar(23) | sí |  |
| vuelo_planes_a0nnyy1j6prd8jo9do5p_cia_transporte | varchar(20) | sí |  |
| vuelo_planes_we2xu8w2b6ocgich6nuo_docs_ready | varchar(20) | sí |  |
| vuelo_planes_we2xu8w2b6ocgich6nuo_hora_prod_bodega | varchar(21) | sí |  |
| vuelo_planes_we2xu8w2b6ocgich6nuo_horario_t_1yg5bp | varchar(21) | sí |  |
| vuelo_planes_we2xu8w2b6ocgich6nuo_k9 | varchar(21) | sí |  |
| vuelo_planes_we2xu8w2b6ocgich6nuo_cia_transporte | varchar(20) | sí |  |
| vuelo_planes_we2xu8w2b6ocgich6nuo_comentarios | varchar(35) | sí |  |
| creado_por | varchar(44) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_recepciones</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| guia_id | bigint(20) unsigned | no | MUL |
| tipo_carga_id | bigint(20) unsigned | no | MUL |
| observaciones | text | sí |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>aereo_recepciones_firebase</strong> — 66 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| registro_principal_id | bigint(20) unsigned | sí | MUL |
| awb_numero | varchar(22) | sí |  |
| mawb_numero | varchar(22) | sí |  |
| awb_1st_leg | varchar(139) | sí |  |
| awb_2nd_leg | varchar(22) | sí |  |
| cliente_nombre | varchar(32) | sí |  |
| embarcador_nombre | varchar(77) | sí |  |
| consignatario_nombre | varchar(63) | sí |  |
| destino | varchar(23) | sí |  |
| piezas | int(11) | sí |  |
| peso | double | sí |  |
| cobrable_peso | decimal(18,4) | sí |  |
| uld_numero | varchar(62) | sí |  |
| cargo_tipo_etiqueta | varchar(20) | sí |  |
| has_baterias_litio | tinyint(1) | sí |  |
| has_mercancia_peligrosa | tinyint(1) | sí |  |
| cargo_tipo | varchar(20) | sí |  |
| bup_numero | varchar(62) | sí |  |
| almacen_tipo | varchar(20) | sí |  |
| vuelo_numero | varchar(25) | sí |  |
| chofer_nombre | varchar(40) | sí |  |
| chofer_id_numero | varchar(50) | sí |  |
| chofer_patente | varchar(20) | sí |  |
| chofer_empresa | varchar(50) | sí |  |
| chofer_id_url | text | sí |  |
| awb_copy_url | text | sí |  |
| observaciones | varchar(65) | sí |  |
| booking_id | bigint(20) unsigned | sí | MUL |
| booking_id_origen | varchar(80) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| awb_index | int(11) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(47) | sí |  |
| almacen_numero | varchar(20) | sí |  |
| almacen_estado | varchar(20) | sí |  |
| estado | varchar(26) | sí |  |
| awb_normalized | varchar(21) | sí |  |
| agente_nombre | varchar(28) | sí |  |
| uld_aerolinea | varchar(32) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| av_sincronizacion_vuelo_id | bigint(20) unsigned | sí | MUL |
| av_sincronizacion_vuelo_id_origen | varchar(80) | sí |  |
| av_sincronizacion_awb_id | bigint(20) unsigned | sí | MUL |
| av_sincronizacion_awb_id_origen | varchar(80) | sí |  |
| av_sincronizacion_error | text | sí |  |
| av_sincronizacion_estado | varchar(24) | sí |  |
| av_sincronizacion_en | datetime(3) | sí |  |
| reconciled_en | datetime(3) | sí |  |
| reconciled_por | varchar(27) | sí |  |
| force_cerrado_en | datetime(3) | sí |  |
| force_cerrado_por | varchar(45) | sí |  |
| force_cerrado_pendiente | int(11) | sí |  |
| force_cerrado | tinyint(1) | sí |  |
| force_av_sincronizacion | tinyint(1) | sí |  |
| split_repartido_en | datetime(3) | sí |  |
| creada_desde_split_de_id | bigint(20) unsigned | sí | MUL |
| reparado_en | datetime(3) | sí |  |
| reparado_motivo | varchar(108) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_retiro_ordenes</strong> — 22 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| pu_numero | varchar(20) | sí |  |
| fecha | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| creado_en | varchar(190) | sí |  |
| creado_por | varchar(45) | sí |  |
| trucking_empresa | varchar(28) | sí |  |
| chofer_nombre | varchar(31) | sí |  |
| mcl_agente | varchar(28) | sí |  |
| notas | varchar(142) | sí |  |
| retiro_location | varchar(45) | sí |  |
| drop_off_location | varchar(52) | sí |  |
| retiro_fecha_hora | varchar(190) | sí |  |
| chofer_pin | varchar(20) | sí |  |
| chofer_cola_id | varchar(190) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_retiro_ordenes_lineas</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| cliente | varchar(27) | sí |  |
| cliente_documento | varchar(20) | sí |  |
| awb | varchar(24) | sí |  |
| pmc | varchar(20) | sí |  |
| piezas | int(11) | sí |  |
| peso | double | sí |  |
| aerolinea | varchar(20) | sí |  |
| picked_up_por | varchar(20) | sí |  |
| delivered_por | varchar(20) | sí |  |
| work_orden | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_retiro_vocab</strong> — 19 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| texto | varchar(49) | sí |  |
| normalizado_id | bigint(20) unsigned | sí | MUL |
| clase | varchar(21) | sí |  |
| excluye_retiro | tinyint(1) | sí |  |
| veces | int(11) | sí |  |
| campos | longtext | sí |  |
| guias | longtext | sí |  |
| primera_vez | datetime(3) | sí |  |
| revisado_por_id | bigint(20) unsigned | sí | MUL |
| revisado | tinyint(1) | sí |  |
| revisado_en | datetime(3) | sí |  |
| ultima_vez | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_splits</strong> — 28 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(27) | sí |  |
| rejected | int(11) | sí |  |
| agente_correo | varchar(44) | sí |  |
| awb_numero | varchar(22) | sí |  |
| expected_bolsas | int(11) | sí |  |
| manifiesto_id | bigint(20) unsigned | sí | MUL |
| started_en | datetime(3) | sí |  |
| duplicates | int(11) | sí |  |
| manual | longtext | sí |  |
| reopened_en | datetime(3) | sí |  |
| cerrado_en | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| scanned | longtext | sí |  |
| limpieza_pruebas | varchar(145) | sí |  |
| informe_url | text | sí |  |
| informe_scanned | int(11) | sí |  |
| informe_expected | int(11) | sí |  |
| informe_generated_en | datetime(3) | sí |  |
| informe_generated_por | varchar(44) | sí |  |
| informe_nombre_archivo | varchar(45) | sí |  |
| informe_path | varchar(75) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_split_escaneos</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| split_id | bigint(20) unsigned | sí | MUL |
| awb_numero | varchar(22) | sí |  |
| agente_correo | varchar(44) | sí |  |
| bolsa_id | varchar(26) | sí |  |
| raw | varchar(26) | sí |  |
| en | datetime(3) | sí |  |
| resultado | varchar(20) | sí |  |
| fuente | varchar(20) | sí |  |
| con_split_cerrado | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_tipos_booking</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| codigo | varchar(30) | no | UNI |
| nombre | varchar(80) | no |  |
| requiere_recepcion | tinyint(1) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>aereo_tipos_carga</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| codigo | varchar(30) | no | UNI |
| nombre | varchar(80) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>aereo_vuelos</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| aerolinea_id | bigint(20) unsigned | no | MUL |
| numero_vuelo | varchar(12) | no |  |
| origen_aeropuerto_id | bigint(20) unsigned | no | MUL |
| destino_aeropuerto_id | bigint(20) unsigned | no | MUL |
| salida_programada | datetime | no | MUL |
| corte_documentos | datetime | sí |  |
| compartido | tinyint(1) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |

</details>

<details><summary><strong>aereo_vuelos_firebase</strong> — 56 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| registro_principal_id | bigint(20) unsigned | sí | MUL |
| vuelo_fecha_hora | varchar(190) | sí |  |
| aerolinea | varchar(95) | sí |  |
| creado_por | varchar(45) | sí |  |
| estado | varchar(20) | sí |  |
| creado_en | datetime(3) | sí |  |
| cutoff_fecha_hora | varchar(190) | sí |  |
| destinos | longtext | sí |  |
| vuelo_numero | varchar(37) | sí |  |
| booking_actualizado | tinyint(1) | sí |  |
| vuelo_estado | varchar(21) | sí |  |
| despachado_en | datetime(3) | sí |  |
| compartido | tinyint(1) | sí |  |
| etd_confirmed | tinyint(1) | sí |  |
| armado_en | datetime(3) | sí |  |
| armado_por | varchar(48) | sí |  |
| doc_pallet_control | longtext | sí |  |
| doc_distribucion | longtext | sí |  |
| was_modificado | tinyint(1) | sí |  |
| aircraft_tipo | varchar(20) | sí |  |
| reopened_por | varchar(45) | sí |  |
| reopened_en | datetime(3) | sí |  |
| doc_do_tsa_historial | longtext | sí |  |
| doc_do_tsa_subido_en | datetime(3) | sí |  |
| doc_do_tsa_nombre_archivo | varchar(36) | sí |  |
| doc_do_tsa_modificado_seen | tinyint(1) | sí |  |
| doc_do_tsa_subido_por | varchar(40) | sí |  |
| doc_do_tsa_version | int(11) | sí |  |
| doc_do_tsa_url | text | sí |  |
| vuelo_tipo | varchar(23) | sí |  |
| doc_manifesto_url | text | sí |  |
| doc_manifesto_nombre_archivo | varchar(49) | sí |  |
| doc_manifesto_version | int(11) | sí |  |
| doc_manifesto_subido_en | datetime(3) | sí |  |
| doc_manifesto_subido_por | varchar(40) | sí |  |
| doc_manifesto_modificado_seen | tinyint(1) | sí |  |
| doc_manifesto_historial | longtext | sí |  |
| doc_import_awb_historial | longtext | sí |  |
| doc_import_awb_nombre_archivo | varchar(28) | sí |  |
| doc_import_awb_version | int(11) | sí |  |
| doc_import_awb_subido_por | varchar(40) | sí |  |
| doc_import_awb_url | text | sí |  |
| doc_import_awb_subido_en | datetime(3) | sí |  |
| doc_import_awb_modificado_seen | tinyint(1) | sí |  |
| desde_modification | tinyint(1) | sí |  |
| vuelo_provisional | tinyint(1) | sí |  |
| cliente_notas | varchar(113) | sí |  |
| provisional_de | varchar(20) | sí |  |
| handling_modo | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_vuelos_firebase_clientes</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| id_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(42) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_vuelos_firebase_doc_distribucion_archivos</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| url | text | sí |  |
| nombre_archivo | varchar(54) | sí |  |
| version | int(11) | sí |  |
| subido_en | datetime(3) | sí |  |
| subido_por | varchar(45) | sí |  |
| modificado_seen | tinyint(1) | sí |  |
| historial | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_vuelos_firebase_doc_do_tsa_archivos</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| url | text | sí |  |
| nombre_archivo | varchar(84) | sí |  |
| version | int(11) | sí |  |
| subido_en | datetime(3) | sí |  |
| subido_por | varchar(40) | sí |  |
| modificado_seen | tinyint(1) | sí |  |
| historial | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_vuelos_firebase_doc_import_awb_archivos</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| historial | longtext | sí |  |
| nombre_archivo | varchar(79) | sí |  |
| version | int(11) | sí |  |
| subido_por | varchar(44) | sí |  |
| url | text | sí |  |
| subido_en | datetime(3) | sí |  |
| modificado_seen | tinyint(1) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_vuelos_firebase_doc_manifesto_archivos</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| url | text | sí |  |
| nombre_archivo | varchar(53) | sí |  |
| version | int(11) | sí |  |
| subido_en | datetime(3) | sí |  |
| subido_por | varchar(40) | sí |  |
| modificado_seen | tinyint(1) | sí |  |
| historial | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>aereo_vuelos_firebase_vuelo_editado_de</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| vuelo_numero | varchar(20) | sí |  |
| vuelo_fecha_hora | datetime(3) | sí |  |
| en | datetime(3) | sí |  |
| por | varchar(25) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>acceso_api_auditoria_bitacora</strong> — 55 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| action | varchar(30) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| timestamp | datetime(3) | sí |  |
| pedido_id | varchar(22) | sí |  |
| resultado | varchar(20) | sí |  |
| estado | int(11) | sí |  |
| booking_id | bigint(20) unsigned | sí | MUL |
| doc_tipo | varchar(26) | sí |  |
| awb | varchar(22) | sí |  |
| version | int(11) | sí |  |
| bytes | int(11) | sí |  |
| method | varchar(20) | sí |  |
| path | varchar(81) | sí |  |
| query_index | varchar(20) | sí |  |
| query_desde | date | sí |  |
| query_hasta | date | sí |  |
| query_cursor | varchar(130) | sí |  |
| ip | varchar(48) | sí |  |
| usuario_agente | varchar(28) | sí |  |
| index | int(11) | sí |  |
| error_code | varchar(30) | sí |  |
| error_en | varchar(79) | sí |  |
| error_es | varchar(98) | sí |  |
| headers_host | varchar(45) | sí |  |
| headers_usuario_agente | varchar(21) | sí |  |
| headers_accept | varchar(20) | sí |  |
| headers_x_cloud_trace_context | varchar(67) | sí |  |
| headers_x_forwarded_proto | varchar(20) | sí |  |
| headers_traceparent | varchar(65) | sí |  |
| headers_x_forwarded_for | varchar(48) | sí |  |
| headers_forwarded | varchar(68) | sí |  |
| headers_x_cliente_data | varchar(20) | sí |  |
| cuerpo | varchar(190) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| returned | int(11) | sí |  |
| route_tipo | varchar(20) | sí |  |
| level | varchar(20) | sí |  |
| proveedor_id | bigint(20) unsigned | sí | MUL |
| retiro_id | varchar(42) | sí |  |
| fuente | varchar(30) | sí |  |
| actor | varchar(42) | sí |  |
| motivo | varchar(73) | sí |  |
| range_desde | date | sí |  |
| range_hasta | date | sí |  |
| page_limit | int(11) | sí |  |
| scopes | longtext | sí |  |
| estado_filter | varchar(20) | sí |  |
| cursor | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>acceso_config</strong> — 56 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| ultimo_numero | int(11) | sí |  |
| current | int(11) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| nota | varchar(46) | sí |  |
| awb_search_v2 | tinyint(1) | sí |  |
| sea_prealerta | tinyint(1) | sí |  |
| assignments | longtext | sí |  |
| default_rol | varchar(20) | sí |  |
| bond_alerta_dias | longtext | sí |  |
| loc_alerta_dias | longtext | sí |  |
| timezone | varchar(26) | sí |  |
| contenedores_bra_max_gw_40 | int(11) | sí |  |
| contenedores_bra_max_gw_20 | int(11) | sí |  |
| contenedores_bra_min_cbm_20 | int(11) | sí |  |
| contenedores_bra_min_cbm_40 | int(11) | sí |  |
| contenedores_col_max_gw_40 | int(11) | sí |  |
| contenedores_col_max_gw_20 | int(11) | sí |  |
| contenedores_col_min_cbm_20 | int(11) | sí |  |
| contenedores_col_min_cbm_40 | int(11) | sí |  |
| contenedores_mex_max_gw_40 | double | sí |  |
| contenedores_mex_max_gw_20 | double | sí |  |
| contenedores_mex_min_cbm_20 | int(11) | sí |  |
| contenedores_mex_min_cbm_40 | int(11) | sí |  |
| contenedores_arg_max_gw_40 | double | sí |  |
| contenedores_arg_max_gw_20 | double | sí |  |
| contenedores_arg_min_cbm_20 | int(11) | sí |  |
| contenedores_arg_min_cbm_40 | int(11) | sí |  |
| contenedores_chl_max_gw_40 | int(11) | sí |  |
| contenedores_chl_max_gw_20 | int(11) | sí |  |
| contenedores_chl_min_cbm_20 | int(11) | sí |  |
| contenedores_chl_min_cbm_40 | int(11) | sí |  |
| contenedores_uru_max_gw_40 | int(11) | sí |  |
| contenedores_uru_max_gw_20 | int(11) | sí |  |
| contenedores_uru_min_cbm_20 | int(11) | sí |  |
| contenedores_uru_min_cbm_40 | int(11) | sí |  |
| contenedores_per_max_gw_40 | double | sí |  |
| contenedores_per_max_gw_20 | double | sí |  |
| contenedores_per_min_cbm_20 | int(11) | sí |  |
| contenedores_per_min_cbm_40 | int(11) | sí |  |
| desde_correo | varchar(40) | sí |  |
| habilitado | tinyint(1) | sí |  |
| test_modo | tinyint(1) | sí |  |
| send_hora | int(11) | sí |  |
| tope | int(11) | sí |  |
| origen_actualizado_por_id | bigint(20) unsigned | sí | MUL |
| prueba_corrida | tinyint(1) | sí |  |
| nota_2 | varchar(100) | sí |  |
| activo | tinyint(1) | sí |  |
| impersonar_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>acceso_config_interno_recipients</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| correo | varchar(45) | sí |  |
| nombre | varchar(24) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>acceso_config_mcl_cc_recipients</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| nombre | varchar(25) | sí |  |
| correo | varchar(41) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>acceso_mcl_usuario_actions</strong> — 21 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| accion | varchar(20) | sí |  |
| uid | varchar(38) | sí |  |
| correo | varchar(47) | sí |  |
| solicitado_por_id | bigint(20) unsigned | sí | MUL |
| solicitado_en | datetime(3) | sí |  |
| proveedores | varchar(58) | sí |  |
| estado | varchar(20) | sí |  |
| ultimo_login | varchar(39) | sí |  |
| usuario_roles_previo | longtext | sí |  |
| nombre | varchar(29) | sí |  |
| resultados_usuario_roles | varchar(20) | sí |  |
| resultados_config | varchar(105) | sí |  |
| correo_usuario_roles | varchar(47) | sí |  |
| resuelto_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>acceso_roles</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| rol | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>acceso_usuario_roles</strong> — 17 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(42) | sí |  |
| modulo_acceso | longtext | sí |  |
| rol | varchar(22) | sí |  |
| correo | varchar(48) | sí |  |
| creado_en | datetime(3) | sí |  |
| cliente_id | varchar(30) | sí |  |
| av_rol | varchar(21) | sí |  |
| habilitado | tinyint(1) | sí |  |
| empresa | varchar(20) | sí |  |
| can_view_cargos | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_almacenaje_alertas</strong> — 17 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| country | varchar(20) | sí |  |
| ultimo_enviado_en | datetime(3) | sí |  |
| po_numero | varchar(22) | sí |  |
| wr_numero | varchar(22) | sí |  |
| tiers_enviado | longtext | sí |  |
| primero_enviado_en | datetime(3) | sí |  |
| send_cantidad | int(11) | sí |  |
| ultimo_enviado_hasta | longtext | sí |  |
| wr_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_almacenaje_alerta_corridas</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| prueba_corrida | tinyint(1) | sí |  |
| requested_en | datetime(3) | sí |  |
| requested_por | varchar(22) | sí |  |
| requested_por_correo_id | bigint(20) unsigned | sí | MUL |
| finished_en | datetime(3) | sí |  |
| error | text | sí |  |
| estado | varchar(20) | sí |  |
| resultado | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_clientes</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(49) | sí |  |
| creado_en | datetime(3) | sí |  |
| almacenaje_alerta_dias_bond | longtext | sí |  |
| almacenaje_alerta_dias_loc | longtext | sí |  |
| almacenaje_alerta_habilitado | tinyint(1) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_clientes_consignatarios</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| notify_hasta | varchar(36) | sí |  |
| nombre | varchar(51) | sí |  |
| full_direccion | varchar(190) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_clientes_correo_recipients</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| notify_wr | tinyint(1) | sí |  |
| nombre | varchar(37) | sí |  |
| notify_docs | tinyint(1) | sí |  |
| destino | varchar(20) | sí |  |
| notify_gate_out | tinyint(1) | sí |  |
| correo | varchar(44) | sí |  |
| notify_almacenaje | tinyint(1) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_clientes_embarcadores</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| nombre | varchar(52) | sí |  |
| city | varchar(27) | sí |  |
| province | varchar(27) | sí |  |
| zip | varchar(20) | sí |  |
| country | varchar(20) | sí |  |
| direccion | varchar(85) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_cliente_facturacion_config</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| inout_logic | varchar(20) | sí |  |
| free_dias_loc | int(11) | sí |  |
| free_dias_bond | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_cliente_facturacion_tarifas</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(31) | sí |  |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| tarifa_nombre | varchar(27) | sí |  |
| facturacion_event | varchar(20) | sí |  |
| unidad | varchar(24) | sí |  |
| precio | decimal(18,4) | sí |  |
| activo | tinyint(1) | sí |  |
| cargo_tipo | varchar(20) | sí |  |
| remarks | varchar(64) | sí |  |
| is_custom | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_consignatarios</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(51) | sí |  |
| full_direccion | varchar(51) | sí |  |
| notify_hasta | text | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_despachos</strong> — 49 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| booking_numero | varchar(28) | sí |  |
| contenedor_tamano | varchar(20) | sí |  |
| naviera | varchar(25) | sí |  |
| transport_empresa | varchar(35) | sí |  |
| scheduled_en | datetime(3) | sí |  |
| consignatarios | longtext | sí |  |
| destinos | longtext | sí |  |
| cliente_names | longtext | sí |  |
| cliente_ids | longtext | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(47) | sí |  |
| loading_tipo | varchar(20) | sí |  |
| drayage | tinyint(1) | sí |  |
| hazmat | tinyint(1) | sí |  |
| total_kg | decimal(18,4) | sí |  |
| booking_pedido_li | varchar(29) | sí |  |
| po_numbers | longtext | sí |  |
| contenedor_numero | varchar(27) | sí |  |
| total_cantidad | int(11) | sí |  |
| wr_ids | longtext | sí |  |
| wr_numbers | longtext | sí |  |
| total_cbm | decimal(18,4) | sí |  |
| seal_numero | varchar(21) | sí |  |
| gate_chofer_foto_url | mediumtext | sí |  |
| gate_chofer_license | varchar(43) | sí |  |
| seal_foto_url | mediumtext | sí |  |
| gate_out_en | datetime(3) | sí |  |
| gate_chofer_nombre | varchar(43) | sí |  |
| contenedor_foto_url | mediumtext | sí |  |
| estado | varchar(20) | sí |  |
| facturacion_estado | varchar(20) | sí |  |
| factura_id | bigint(20) unsigned | sí | MUL |
| partial_wr_ids | longtext | sí |  |
| naviera_other | varchar(39) | sí |  |
| gate_out_informe_path | varchar(82) | sí |  |
| gate_out_informe_por | varchar(45) | sí |  |
| gate_out_informe_en | datetime(3) | sí |  |
| gate_out_informe_url | text | sí |  |
| partial_load | longtext | sí |  |
| bol_numero | varchar(28) | sí |  |
| camion_patente | varchar(20) | sí |  |
| cargo_foto_urls | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_despachos_corrections</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| corrected_en | datetime(3) | sí |  |
| corrected_por | varchar(47) | sí |  |
| changes | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_despachos_linea_allocations</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| wr_id | bigint(20) unsigned | sí | MUL |
| wr_linea_id | bigint(20) unsigned | sí | MUL |
| wr_linea_id_origen | varchar(80) | sí |  |
| allocated_cantidad | int(11) | sí |  |
| total_cantidad | int(11) | sí |  |
| cbm | double | sí |  |
| peso_kg | int(11) | sí |  |
| nota | varchar(51) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_despachos_return_events</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| returned_en | datetime(3) | sí |  |
| returned_por | varchar(43) | sí |  |
| motivo | varchar(28) | sí |  |
| port_hasta_almacen | int(11) | sí |  |
| almacen_hasta_port | int(11) | sí |  |
| waiting_hora | int(11) | sí |  |
| weekend_tarifa | int(11) | sí |  |
| total | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_despacho_loaded_piezas</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| codigo_barras_id | bigint(20) unsigned | sí | MUL |
| despacho_id | bigint(20) unsigned | sí | MUL |
| wr_id | bigint(20) unsigned | sí | MUL |
| wr_numero | varchar(22) | sí |  |
| wr_linea_id | bigint(20) unsigned | sí | MUL |
| pieza_numero | int(11) | sí |  |
| po_numero | varchar(26) | sí |  |
| loaded_en | datetime(3) | sí |  |
| loaded_por | varchar(45) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_facturacion_cargos</strong> — 36 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| facturacion_event | varchar(20) | sí |  |
| cargo_nombre | varchar(60) | sí |  |
| unidad | varchar(24) | sí |  |
| cantidad | double | sí |  |
| unidad_precio | decimal(18,4) | sí |  |
| total | decimal(18,4) | sí |  |
| moneda | varchar(20) | sí |  |
| wr_id | bigint(20) unsigned | sí | MUL |
| wr_id_origen | varchar(80) | sí |  |
| wr_numero | varchar(22) | sí |  |
| po_numero | varchar(190) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(49) | sí |  |
| cargo_tipo | varchar(20) | sí |  |
| origen_estado_id | bigint(20) unsigned | sí | MUL |
| estado_id_origen | varchar(80) | sí |  |
| creado_en | datetime(3) | sí |  |
| despacho_id | bigint(20) unsigned | sí | MUL |
| despacho_id_origen | varchar(80) | sí |  |
| creado_por | varchar(45) | sí |  |
| fuente | varchar(24) | sí |  |
| factura_id | bigint(20) unsigned | sí | MUL |
| factura_numero | varchar(21) | sí |  |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| cliente_tarifa_id | varchar(190) | sí |  |
| descripcion | varchar(20) | sí |  |
| registered_en | datetime(3) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| manual | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_facturacion_profiles</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(49) | sí |  |
| cliente_nombre_2 | varchar(49) | sí |  |
| destinos | longtext | sí |  |
| notify_hasta | text | sí |  |
| pago_plazo_dias | int(11) | sí |  |
| pago_plazo_desde | varchar(20) | sí |  |
| pago_plazo_clase | varchar(20) | sí |  |
| observaciones | varchar(20) | sí |  |
| activo | tinyint(1) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_facturacion_profiles_contactos</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| nombre | varchar(37) | sí |  |
| rol | varchar(50) | sí |  |
| telefono | varchar(40) | sí |  |
| correo | varchar(48) | sí |  |
| activo | tinyint(1) | sí |  |
| notify_wr | tinyint(1) | sí |  |
| notify_despacho | tinyint(1) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_facturas</strong> — 42 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| factura_numero | varchar(21) | sí |  |
| despacho_id | bigint(20) unsigned | sí | MUL |
| booking_numero | varchar(25) | sí |  |
| contenedor_numero | varchar(27) | sí |  |
| cliente_nombre | varchar(49) | sí |  |
| profile_id | bigint(20) unsigned | sí | MUL |
| plazo | varchar(20) | sí |  |
| ajuste_clase | varchar(20) | sí |  |
| ajuste_calc | varchar(20) | sí |  |
| ajuste_value | int(11) | sí |  |
| ajuste_monto | decimal(18,4) | sí |  |
| ajuste_nota | varchar(51) | sí |  |
| impuesto | int(11) | sí |  |
| creado_en | datetime(3) | sí |  |
| enviado_en | datetime(3) | sí |  |
| fecha | datetime(3) | sí |  |
| total | decimal(18,4) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| subtotal | decimal(18,4) | sí |  |
| vencimiento_fecha | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| anulado_en | datetime(3) | sí |  |
| fuente | varchar(20) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| notify_hasta | varchar(190) | sí |  |
| contactos_correos | longtext | sí |  |
| reference | varchar(48) | sí |  |
| cargo_ids | longtext | sí |  |
| moneda | varchar(20) | sí |  |
| pago_plazo_clase | varchar(20) | sí |  |
| pago_plazo_dias | int(11) | sí |  |
| origen_creado_por_id | bigint(20) unsigned | sí | MUL |
| change_bitacora | longtext | sí |  |
| descuento_monto | decimal(18,4) | sí |  |
| descuento_nota | varchar(44) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_facturas_cargos</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| id_id | bigint(20) unsigned | sí | MUL |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| cliente_tarifa_id | varchar(190) | sí |  |
| cargo_nombre | varchar(45) | sí |  |
| descripcion | varchar(20) | sí |  |
| unidad | varchar(20) | sí |  |
| cantidad | int(11) | sí |  |
| unidad_precio | int(11) | sí |  |
| list_precio | int(11) | sí |  |
| total | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_inventory_documentos</strong> — 34 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| check_inv | varchar(20) | sí |  |
| cliente_nombre | varchar(31) | sí |  |
| ultimo_modificado_en | longtext | sí |  |
| ultimo_modificado_por | varchar(47) | sí |  |
| origen_id | varchar(30) | sí |  |
| tarifario | varchar(33) | sí |  |
| wr_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| creado_en | datetime(3) | sí |  |
| check_pl | varchar(20) | sí |  |
| wr_numero | varchar(22) | sí |  |
| po_numero | varchar(36) | sí |  |
| check_7512 | varchar(20) | sí |  |
| check_co | varchar(20) | sí |  |
| br | varchar(30) | sí |  |
| total_kg | decimal(18,4) | sí |  |
| check_dreb | varchar(20) | sí |  |
| br_locked | tinyint(1) | sí |  |
| proveedor | varchar(52) | sí |  |
| check_mc | varchar(20) | sí |  |
| tarifario_locked | tinyint(1) | sí |  |
| total_piezas | int(11) | sí |  |
| check_sli | varchar(20) | sí |  |
| total_cbm | decimal(18,4) | sí |  |
| country | varchar(20) | sí |  |
| cargo_tipo | varchar(20) | sí |  |
| lifecycle_estado | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_inventory_documentos_archive</strong> — 37 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| br_locked | tinyint(1) | sí |  |
| ultimo_modificado_por | varchar(47) | sí |  |
| check_dreb | varchar(20) | sí |  |
| ultimo_modificado_en | longtext | sí |  |
| tarifario | varchar(20) | sí |  |
| tarifario_locked | tinyint(1) | sí |  |
| check_co | varchar(20) | sí |  |
| check_inv | varchar(20) | sí |  |
| cliente_nombre | varchar(31) | sí |  |
| id_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| proveedor | varchar(52) | sí |  |
| check_7512 | varchar(20) | sí |  |
| wr_numero | varchar(22) | sí |  |
| total_cbm | decimal(18,4) | sí |  |
| total_piezas | int(11) | sí |  |
| total_kg | decimal(18,4) | sí |  |
| cargo_tipo | varchar(20) | sí |  |
| wr_id | bigint(20) unsigned | sí | MUL |
| br | varchar(20) | sí |  |
| country | varchar(20) | sí |  |
| creado_en | datetime(3) | sí |  |
| check_sli | varchar(20) | sí |  |
| check_pl | varchar(20) | sí |  |
| check_mc | varchar(20) | sí |  |
| po_numero | varchar(36) | sí |  |
| archived_en | datetime(3) | sí |  |
| archived_motivo | varchar(35) | sí |  |
| original_doc_id | bigint(20) unsigned | sí | MUL |
| merged_into_doc_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_inventory_documentos_archive_archivos</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| url | text | sí |  |
| almacenaje_path | varchar(165) | sí |  |
| subido_por | varchar(47) | sí |  |
| subido_en | varchar(190) | sí |  |
| nombre_archivo | varchar(112) | sí |  |
| origen_id | varchar(40) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_inventory_documentos_archive_comentarios</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| usuario_id | bigint(20) unsigned | sí | MUL |
| usuario_id_origen | varchar(80) | sí |  |
| borrado | tinyint(1) | sí |  |
| usuario_nombre | varchar(47) | sí |  |
| creado_en | longtext | sí |  |
| origen_id | varchar(34) | sí |  |
| texto | varchar(61) | sí |  |
| creado_por | varchar(40) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_inventory_documentos_archivos</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| origen_id | varchar(40) | sí |  |
| subido_en | varchar(190) | sí |  |
| url | text | sí |  |
| almacenaje_path | varchar(165) | sí |  |
| nombre_archivo | varchar(112) | sí |  |
| subido_por | varchar(47) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_inventory_documentos_comentarios</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| origen_id | varchar(34) | sí |  |
| texto | text | sí |  |
| usuario_nombre | varchar(47) | sí |  |
| usuario_id | bigint(20) unsigned | sí | MUL |
| usuario_id_origen | varchar(80) | sí |  |
| creado_en | longtext | sí |  |
| borrado | tinyint(1) | sí |  |
| borrado_en | datetime(3) | sí |  |
| borrado_por | varchar(39) | sí |  |
| creado_por | varchar(40) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_inventory_doc_bitacoras</strong> — 39 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| usuario_correo | varchar(47) | sí |  |
| wr_id | bigint(20) unsigned | sí | MUL |
| wr_id_origen | varchar(80) | sí |  |
| cliente_nombre | varchar(31) | sí |  |
| timestamp | datetime(3) | sí |  |
| po_numero | varchar(44) | sí |  |
| wr_numero | varchar(178) | sí |  |
| action | varchar(34) | sí |  |
| details | longtext | sí |  |
| usuario_id | bigint(20) unsigned | sí | MUL |
| usuario_id_origen | varchar(80) | sí |  |
| doc_recepcion_id | bigint(20) unsigned | sí | MUL |
| doc_recepcion_id_origen | varchar(80) | sí |  |
| booking_id | bigint(20) unsigned | sí | MUL |
| booking_id_origen | varchar(80) | sí |  |
| awb_numero | varchar(22) | sí |  |
| av_vuelo_id | bigint(20) unsigned | sí | MUL |
| av_vuelo_id_origen | varchar(80) | sí |  |
| av_awb_id | bigint(20) unsigned | sí | MUL |
| av_awb_id_origen | varchar(80) | sí |  |
| av_vuelo_creado | tinyint(1) | sí |  |
| detail | varchar(44) | sí |  |
| usuario | varchar(45) | sí |  |
| uld_id | bigint(20) unsigned | sí | MUL |
| uld_id_origen | varchar(80) | sí |  |
| uld_numero | varchar(20) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_numero | varchar(20) | sí |  |
| before_gross_peso_manual | int(11) | sí |  |
| after_gross_peso_manual | int(11) | sí |  |
| net_peso_piezas | double | sí |  |
| net_peso_final | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_recibos</strong> — 80 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| wr_numero | varchar(22) | sí |  |
| empresa_nombre | varchar(52) | sí |  |
| po_numero | varchar(36) | sí |  |
| hasta_port | varchar(20) | sí |  |
| chofer_nombre | varchar(39) | sí |  |
| chofer_license | varchar(34) | sí |  |
| declared_piezas | int(11) | sí |  |
| observaciones | varchar(119) | sí |  |
| cargo_tipo | varchar(20) | sí |  |
| notify_hasta | varchar(36) | sí |  |
| cliente_id | varchar(30) | sí |  |
| cliente_nombre | varchar(40) | sí |  |
| consignatario_nombre | varchar(47) | sí |  |
| consignatario_id | varchar(190) | sí |  |
| desde_port | varchar(20) | sí |  |
| estado | varchar(20) | sí |  |
| fuente | varchar(28) | sí |  |
| so_id | bigint(20) unsigned | sí | MUL |
| so_id_origen | varchar(80) | sí |  |
| so_numero | varchar(24) | sí |  |
| awb_numero | varchar(100) | sí |  |
| counter_estado | varchar(20) | sí |  |
| physical_estado | varchar(20) | sí |  |
| physical_por | varchar(38) | sí |  |
| counter_por | varchar(38) | sí |  |
| total_cantidad | int(11) | sí |  |
| total_cbm | decimal(18,4) | sí |  |
| total_peso_kg | decimal(18,4) | sí |  |
| creado_en | datetime(3) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| has_sku_lineas | tinyint(1) | sí |  |
| subido_hasta_cliente | tinyint(1) | sí |  |
| contenedor_numero | varchar(27) | sí |  |
| despacho_booking_numero | varchar(28) | sí |  |
| despachado_en | datetime(3) | sí |  |
| despacho_estado | varchar(20) | sí |  |
| despacho_seal_numero | varchar(21) | sí |  |
| despacho_chofer_nombre | varchar(43) | sí |  |
| foto_cantidad | int(11) | sí |  |
| chofer_license_foto_url | mediumtext | sí |  |
| consignatario_nombre_2 | varchar(47) | sí |  |
| po_numbers_normalized | longtext | sí |  |
| origen | varchar(24) | sí |  |
| lifecycle_estado | varchar(20) | sí |  |
| declared | longtext | sí |  |
| declared_locked | tinyint(1) | sí |  |
| fulfills_prealerts | longtext | sí |  |
| recibido_in_wr_id | varchar(190) | sí |  |
| llegada_split_of | varchar(190) | sí |  |
| booked_en | datetime(3) | sí |  |
| booked_por_id | bigint(20) unsigned | sí | MUL |
| booked_por_correo | varchar(39) | sí |  |
| declared_peso_kg | double | sí |  |
| cancelled_en | datetime(3) | sí |  |
| cancel_motivo | varchar(40) | sí |  |
| cancelled_por | varchar(39) | sí |  |
| merged_into_id | bigint(20) unsigned | sí | MUL |
| merged_en | datetime(3) | sí |  |
| merged_into_wr | varchar(22) | sí |  |
| merged_por | varchar(43) | sí |  |
| merged_desde | longtext | sí |  |
| embalaje_list_archivo_nombre | varchar(102) | sí |  |
| embalaje_list_almacenaje_path | varchar(162) | sí |  |
| embalaje_list_archivo_url | text | sí |  |
| embalaje_list_subido_en | datetime(3) | sí |  |
| embalaje_list_subido_por_correo | varchar(45) | sí |  |
| embalaje_list_subido_por_rol | varchar(20) | sí |  |
| embalaje_list_sku_cantidad | int(11) | sí |  |
| embalaje_list_total_cantidad | int(11) | sí |  |
| embalaje_list_header_row | int(11) | sí |  |
| embalaje_list_recibido_col | int(11) | sí |  |
| embalaje_list_po_in_archivo | varchar(20) | sí |  |
| despacho_bol_numero | varchar(28) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_skid_entregas</strong> — 17 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(27) | sí |  |
| fecha | date | sí |  |
| cantidad | int(11) | sí |  |
| remito | varchar(20) | sí |  |
| nota | varchar(20) | sí |  |
| creado_por | varchar(45) | sí |  |
| creado_en | datetime(3) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| origen_actualizado_por_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_skid_mensual</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(27) | sí |  |
| mes | varchar(20) | sí |  |
| skids | int(11) | sí |  |
| ulds | int(11) | sí |  |
| calculado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>almacen_tarifa_tarifario</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(45) | sí |  |
| facturacion_event | varchar(20) | sí |  |
| unidad | varchar(24) | sí |  |
| precio | int(11) | sí |  |
| moneda | varchar(20) | sí |  |
| cargo_tipo | varchar(20) | sí |  |
| activo | tinyint(1) | sí |  |
| remarks | varchar(80) | sí |  |
| sort_orden | int(11) | sí |  |
| contenedor_tamano | varchar(20) | sí |  |
| loading_tipo | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_almacen_recibos</strong> — 39 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| awb_id | bigint(20) unsigned | sí | MUL |
| awb_id_origen | varchar(80) | sí |  |
| awb_numero | varchar(22) | sí |  |
| wr_numero | int(11) | sí |  |
| origen | varchar(20) | sí |  |
| destino | varchar(20) | sí |  |
| doc_url | text | sí |  |
| doc_nombre_archivo | varchar(46) | sí |  |
| creado_en | datetime(3) | sí |  |
| subido_por_id | bigint(20) unsigned | sí | MUL |
| total_peso_kg | int(11) | sí |  |
| total_piezas | int(11) | sí |  |
| total_volumen | decimal(18,4) | sí |  |
| agente_nombre | varchar(37) | sí |  |
| wr_estado | varchar(20) | sí |  |
| wr_fecha_hora | varchar(27) | sí |  |
| ai_estado | varchar(20) | sí |  |
| scale_numero | varchar(20) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| wr_codigo_barras | varchar(22) | sí |  |
| agente_code | varchar(20) | sí |  |
| totals_raw_piezas | int(11) | sí |  |
| totals_raw_volumen_f3 | varchar(20) | sí |  |
| totals_raw_total_volumen | decimal(18,4) | sí |  |
| totals_raw_total_peso_kg | int(11) | sí |  |
| totals_raw_total_cargo | decimal(18,4) | sí |  |
| totals_raw_unidades | int(11) | sí |  |
| confirmed_por_id | bigint(20) unsigned | sí | MUL |
| confirmed_en | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_almacen_recibos_lineas</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| cantidad | int(11) | sí |  |
| embalaje_tipo | varchar(21) | sí |  |
| largo_in | int(11) | sí |  |
| ancho_in | int(11) | sí |  |
| alto_in | int(11) | sí |  |
| volumen_cbf | double | sí |  |
| peso_kg | int(11) | sí |  |
| cargo | int(11) | sí |  |
| location | varchar(20) | sí |  |
| ct | varchar(20) | sí |  |
| remarks | varchar(31) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_armado_ulds</strong> — 23 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| uld_numero | varchar(23) | sí |  |
| conf | varchar(20) | sí |  |
| tipo | varchar(20) | sí |  |
| max_peso_kg | int(11) | sí |  |
| tara_kg | int(11) | sí |  |
| destino | varchar(20) | sí |  |
| notas | varchar(25) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(44) | sí |  |
| awb_numbers | longtext | sí |  |
| estado | varchar(20) | sí |  |
| gross_peso_manual_en | varchar(190) | sí |  |
| gross_peso_manual_por | varchar(190) | sí |  |
| gross_peso_manual | varchar(190) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_awb_bitacoras</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| awb_numero | varchar(176) | sí |  |
| event | varchar(39) | sí |  |
| detail | text | sí |  |
| usuario | varchar(62) | sí |  |
| timestamp | datetime(3) | sí |  |
| awb_id | bigint(20) unsigned | sí | MUL |
| awb_id_origen | varchar(80) | sí |  |
| tipo | varchar(27) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_config</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| actualizado_en | datetime(3) | sí |  |
| matrix | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_config_features</strong> — 5 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| etiqueta | varchar(37) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_entrega_ordenes</strong> — 29 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| do_numero | varchar(20) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| vuelo_numero | varchar(27) | sí |  |
| fecha | datetime(3) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(45) | sí |  |
| awb_numbers | longtext | sí |  |
| uld_numbers | longtext | sí |  |
| custody_method | varchar(20) | sí |  |
| mcl_agente | varchar(45) | sí |  |
| chofer_nombre | varchar(29) | sí |  |
| seal_numero | varchar(21) | sí |  |
| trucking_empresa | varchar(27) | sí |  |
| despachado_por | varchar(44) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| despachado_en | datetime(3) | sí |  |
| chofer_pin | varchar(20) | sí |  |
| estado | varchar(20) | sí |  |
| seguimiento_id | bigint(20) unsigned | sí | MUL |
| vuelo_ids | longtext | sí |  |
| vuelo_numbers | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_facturacion_clientes</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(25) | sí |  |
| activo | tinyint(1) | sí |  |
| creado_en | datetime(3) | sí |  |
| direccion | varchar(54) | sí |  |
| ultimo_numero_externo | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_facturacion_config</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| impuesto_id | varchar(20) | sí |  |
| notification_correos | varchar(168) | sí |  |
| modo | varchar(20) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| cliente_nombre | varchar(26) | sí |  |
| fija_tarifa | decimal(18,4) | sí |  |
| cliente_direccion | varchar(51) | sí |  |
| pago_plazo_dias | int(11) | sí |  |
| actualizado_por | varchar(20) | sí |  |
| pago_plazo_etiqueta | varchar(20) | sí |  |
| cuenta_numero | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_facturacion_config_brackets</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| tarifa_per_kg | decimal(18,4) | sí |  |
| min_kg | int(11) | sí |  |
| max_kg | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_facturacion_config_contactos</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| correo | varchar(38) | sí |  |
| nombre | varchar(39) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_facturas</strong> — 36 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| pago_plazo_etiqueta | varchar(20) | sí |  |
| reference | text | sí |  |
| fija_tarifa | decimal(18,4) | sí |  |
| cuenta_numero | varchar(20) | sí |  |
| total_kg | decimal(18,4) | sí |  |
| ajuste_nota | varchar(190) | sí |  |
| subtotal | decimal(18,4) | sí |  |
| vencimiento_fecha | date | sí |  |
| total | decimal(18,4) | sí |  |
| creado_por | varchar(43) | sí |  |
| fecha | datetime(3) | sí |  |
| ajuste | varchar(190) | sí |  |
| modo | varchar(20) | sí |  |
| facturar_hasta_direccion | varchar(51) | sí |  |
| facturar_hasta_nombre | varchar(26) | sí |  |
| bracket_desarmado | longtext | sí |  |
| creado_en | datetime(3) | sí |  |
| factura_numero | varchar(22) | sí |  |
| estado | varchar(20) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_numero | varchar(20) | sí |  |
| periodo | varchar(20) | sí |  |
| periodo_inicio | date | sí |  |
| periodo_fin | date | sí |  |
| fuente | varchar(20) | sí |  |
| fuente_nota | varchar(184) | sí |  |
| corrected_en | datetime(3) | sí |  |
| previous_values | longtext | sí |  |
| corrected_por | varchar(42) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_facturas_lineas</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| gross_peso_kg | double | sí |  |
| whr_peso_kg | double | sí |  |
| tarifa | decimal(18,4) | sí |  |
| vuelo_numero | varchar(20) | sí |  |
| awb_numero | varchar(23) | sí |  |
| total | decimal(18,4) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_facturas_manual_cargos</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| descripcion | varchar(61) | sí |  |
| cantidad | int(11) | sí |  |
| tarifa | decimal(18,4) | sí |  |
| total | decimal(18,4) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_facturas_vuelos</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| fecha | datetime(3) | sí |  |
| total_kg | decimal(18,4) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| vuelo_numero | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_manifiesto_checks</strong> — 26 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| awb_id | bigint(20) unsigned | sí | MUL |
| awb_id_origen | varchar(80) | sí |  |
| awb_numero | varchar(23) | sí |  |
| doc_url | text | sí |  |
| doc_nombre_archivo | varchar(186) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(44) | sí |  |
| ai_summary | text | sí |  |
| ai_estado | varchar(20) | sí |  |
| estado | varchar(20) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| resolved_por | varchar(44) | sí |  |
| resolved_en | datetime(3) | sí |  |
| resolved_nota | text | sí |  |
| ai_error | text | sí |  |
| replaced_en | datetime(3) | sí |  |
| vuelo_corregido | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_manifiesto_checks_flagged_keywords</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| term | varchar(70) | sí |  |
| category | varchar(72) | sí |  |
| severity | varchar(23) | sí |  |
| page | int(11) | sí |  |
| reference | varchar(113) | sí |  |
| context | text | sí |  |
| page_actual | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_manual_cargos</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| tarifa | decimal(18,4) | sí |  |
| total | decimal(18,4) | sí |  |
| descripcion | varchar(28) | sí |  |
| creado_en | datetime(3) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| cantidad | int(11) | sí |  |
| origen_creado_por_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_mercancia_peligrosa_dictionary</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_mercancia_peligrosa_dictionary_keywords</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| category | varchar(20) | sí |  |
| activo | tinyint(1) | sí |  |
| severity | varchar(20) | sí |  |
| term | varchar(29) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_pallet_tags</strong> — 33 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| destino | varchar(20) | sí |  |
| doc_url | text | sí |  |
| doc_nombre_archivo | varchar(189) | sí |  |
| fuente_nombre_archivo | varchar(186) | sí |  |
| fuente_page | int(11) | sí |  |
| creado_en | datetime(3) | sí |  |
| subido_por | varchar(45) | sí |  |
| fecha | date | sí |  |
| prepared_por | varchar(24) | sí |  |
| total_peso_kg | decimal(18,4) | sí |  |
| pallet_numero | varchar(21) | sí |  |
| total_piezas | int(11) | sí |  |
| ai_processed_en | datetime(3) | sí |  |
| unmatched_lineas | longtext | sí |  |
| actualizado_en | datetime(3) | sí |  |
| duplicate_of_id | bigint(20) unsigned | sí | MUL |
| ai_estado | varchar(20) | sí |  |
| screeneadas | tinyint(1) | sí |  |
| notas | longtext | sí |  |
| total_peso_lbs | int(11) | sí |  |
| fuente | varchar(22) | sí |  |
| duplicado_nota | varchar(93) | sí |  |
| tare_kg | int(11) | sí |  |
| gross_peso_kg | int(11) | sí |  |
| screening_certificado_id | varchar(190) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_pallet_tags_lineas</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| awb_numero | varchar(23) | sí |  |
| piezas | int(11) | sí |  |
| peso_kg | double | sí |  |
| remark | varchar(30) | sí |  |
| corregido | varchar(80) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_physical_piezas</strong> — 28 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| awb_id | bigint(20) unsigned | sí | MUL |
| awb_id_origen | varchar(80) | sí |  |
| awb_numero | varchar(22) | sí |  |
| pieza_numero | int(11) | sí |  |
| peso_kg | int(11) | sí |  |
| largo_cm | double | sí |  |
| ancho_cm | double | sí |  |
| alto_cm | double | sí |  |
| vol_peso_kg | double | sí |  |
| embalaje_tipo | varchar(21) | sí |  |
| condicion | varchar(20) | sí |  |
| notas | varchar(31) | sí |  |
| codigo_barras | varchar(23) | sí |  |
| almacen_numero | varchar(20) | sí |  |
| wr_id | bigint(20) unsigned | sí | MUL |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(44) | sí |  |
| uld_id | bigint(20) unsigned | sí | MUL |
| dist_comentario | varchar(190) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_tampa_cargo_facturas</strong> — 25 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| factura_numero | varchar(21) | sí |  |
| cliente_nombre | varchar(25) | sí |  |
| cliente_direccion | varchar(54) | sí |  |
| periodo_etiqueta | varchar(30) | sí |  |
| periodo_inicio | date | sí |  |
| periodo_fin | date | sí |  |
| issue_fecha | date | sí |  |
| vencimiento_fecha | date | sí |  |
| plazo | varchar(20) | sí |  |
| reference | varchar(29) | sí |  |
| tarifa_per_kg | decimal(18,4) | sí |  |
| total_kg | int(11) | sí |  |
| total_monto | decimal(18,4) | sí |  |
| estado | varchar(20) | sí |  |
| fuente_excel_almacenaje_path | varchar(101) | sí |  |
| fuente_excel_nombre_archivo | varchar(58) | sí |  |
| creado_en | datetime(3) | sí |  |
| origen_creado_por_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_tampa_cargo_factura_lineas</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| factura_id | bigint(20) unsigned | sí | MUL |
| awb_numero | varchar(21) | sí |  |
| destino | varchar(20) | sí |  |
| fecha | varchar(190) | sí |  |
| fecha_suspicious | tinyint(1) | sí |  |
| base | varchar(20) | sí |  |
| whs | varchar(20) | sí |  |
| totpieces | int(11) | sí |  |
| totweight | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_vuelos</strong> — 30 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| vuelo_numero | varchar(27) | sí |  |
| etd | datetime(3) | sí |  |
| destino | varchar(20) | sí |  |
| origen | varchar(20) | sí |  |
| screening_completo | tinyint(1) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(44) | sí |  |
| av_sincronizacion_fuente_id | bigint(20) unsigned | sí | MUL |
| af_vuelo_id | bigint(20) unsigned | sí | MUL |
| af_vuelo_id_origen | varchar(80) | sí |  |
| has_mercancia_peligrosa | tinyint(1) | sí |  |
| has_baterias_litio | tinyint(1) | sí |  |
| total_awbs | int(11) | sí |  |
| total_piezas | int(11) | sí |  |
| total_gross_kg | decimal(18,4) | sí |  |
| total_chw_kg | decimal(18,4) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| estado | varchar(21) | sí |  |
| doc_distribucion | longtext | sí |  |
| dim_unidad | varchar(20) | sí |  |
| doc_pallet_control | longtext | sí |  |
| armado_en | datetime(3) | sí |  |
| armado_por_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_vuelos_notas</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| texto | varchar(120) | sí |  |
| creado_en | datetime(3) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_vuelo_awbs</strong> — 81 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| awb_numero | varchar(23) | sí |  |
| mercancia_peligrosa | tinyint(1) | sí |  |
| baterias_litio | tinyint(1) | sí |  |
| baterias_litio_detail | text | sí |  |
| screeneadas_pcs | int(11) | sí |  |
| screening_estado | varchar(20) | sí |  |
| creado_en | datetime(3) | sí |  |
| doc_awb_nombre_archivo | varchar(89) | sí |  |
| doc_awb_url | text | sí |  |
| ai_processed_en | datetime(3) | sí |  |
| agente_nombre | varchar(129) | sí |  |
| gross_peso_kg | double | sí |  |
| consignatario_nombre | text | sí |  |
| chw_kg | double | sí |  |
| iac | varchar(71) | sí |  |
| embarcador_telefono | varchar(38) | sí |  |
| ai_estado | varchar(20) | sí |  |
| ai_error | varchar(36) | sí |  |
| piezas | int(11) | sí |  |
| nature_of_goods | text | sí |  |
| embarcador_nombre | text | sí |  |
| scr_pcs | int(11) | sí |  |
| scr_pcs_other | int(11) | sí |  |
| scr_mcl_representante | varchar(26) | sí |  |
| scr_over | tinyint(1) | sí |  |
| scr_estado | varchar(20) | sí |  |
| scr_pcs_k9 | int(11) | sí |  |
| estado | varchar(20) | sí |  |
| manifiesto_estado | varchar(20) | sí |  |
| scr_rule | varchar(20) | sí |  |
| scr_agente | varchar(33) | sí |  |
| scr_certificado_url | text | sí |  |
| scr_fecha | datetime(3) | sí |  |
| scr_certificado_cantidad | int(11) | sí |  |
| scr_actualizado_en | datetime(3) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| total_pcs_in_pallets | int(11) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| mercancia_peligrosa_codes | longtext | sí |  |
| av_manually_edited | tinyint(1) | sí |  |
| moved_en | datetime(3) | sí |  |
| removed_en | varchar(20) | sí |  |
| moved_desde_vuelo_id | bigint(20) unsigned | sí | MUL |
| moved_desde_vuelo_id_origen | varchar(80) | sí |  |
| removal_motivo_detail | varchar(53) | sí |  |
| removed_por | varchar(20) | sí |  |
| removal_motivo | varchar(20) | sí |  |
| moved_por | varchar(62) | sí |  |
| av_sincronizacion_fuente_id | bigint(20) unsigned | sí | MUL |
| af_booking_id | bigint(20) unsigned | sí | MUL |
| af_booking_id_origen | varchar(80) | sí |  |
| af_doc_recepcion_id | bigint(20) unsigned | sí | MUL |
| af_doc_recepcion_id_origen | varchar(80) | sí |  |
| doc_consolidated_en | longtext | sí |  |
| billable | tinyint(1) | sí |  |
| af_enlazada_en | datetime(3) | sí |  |
| af_enlazada_por | varchar(43) | sí |  |
| almacen_numero | varchar(20) | sí |  |
| recepcion_estado | varchar(20) | sí |  |
| recibido_peso_kg | int(11) | sí |  |
| recibido_piezas | int(11) | sí |  |
| scr_corregido_de | varchar(20) | sí |  |
| scr_corregido_motivo | varchar(89) | sí |  |
| scr_corregido_en | datetime(3) | sí |  |
| scr_corregido_por_id | bigint(20) unsigned | sí | MUL |
| manually_completado | tinyint(1) | sí |  |
| inv_estado_manual_estado | varchar(20) | sí |  |
| inv_estado_manual_por | varchar(44) | sí |  |
| inv_estado_manual_en | datetime(3) | sí |  |
| whr_excepcion | int(11) | sí |  |
| cargo_excepcion | double | sí |  |
| ai_raw_respuesta | text | sí |  |
| doc_mercancia_peligrosa_url | text | sí |  |
| doc_mercancia_peligrosa_nombre_archivo | varchar(34) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_vuelo_awbs_doc_extra_archivos</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| url | text | sí |  |
| nombre_archivo | varchar(77) | sí |  |
| subido_en | datetime(3) | sí |  |
| subido_por | varchar(44) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>av_vuelo_awbs_scr_certificados</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| id_id | bigint(20) unsigned | sí | MUL |
| method | varchar(20) | sí |  |
| uld | varchar(20) | sí |  |
| screeneadas_en | datetime(3) | sí |  |
| piezas | int(11) | sí |  |
| counted | tinyint(1) | sí |  |
| handler | varchar(33) | sí |  |
| mcl_representante | varchar(26) | sí |  |
| nota | varchar(63) | sí |  |
| certificado_pdf_url | text | sí |  |
| certificado_pdfs | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_clientes</strong> — 21 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| contacto_telefono | varchar(23) | sí |  |
| tipo | varchar(20) | sí |  |
| facturacion_direccion | varchar(57) | sí |  |
| activo | tinyint(1) | sí |  |
| notas | varchar(26) | sí |  |
| creado_en | datetime(3) | sí |  |
| empresa_legal_nombre | varchar(57) | sí |  |
| direccion | varchar(57) | sí |  |
| nombre | varchar(57) | sí |  |
| pago_plazo_dias | int(11) | sí |  |
| impuesto_id | varchar(22) | sí |  |
| contacto_correo | varchar(52) | sí |  |
| pago_plazo_etiqueta | varchar(20) | sí |  |
| contacto_nombre | varchar(31) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_clientes_correo_recipients</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| correo | varchar(52) | sí |  |
| nombre | varchar(31) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_cliente_tarifa_excepciones</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(27) | sí |  |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| tarifa_nombre | varchar(33) | sí |  |
| precio | decimal(18,4) | sí |  |
| minimo_cargo | int(11) | sí |  |
| activo | tinyint(1) | sí |  |
| creado_en | datetime(3) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_entrega_ordenes</strong> — 38 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| chofer_nombre | varchar(29) | sí |  |
| creado_por | varchar(44) | sí |  |
| custody_method | varchar(24) | sí |  |
| trucking_empresa | varchar(35) | sí |  |
| cliente_nombre | varchar(31) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| total_peso | decimal(18,4) | sí |  |
| creado_en | datetime(3) | sí |  |
| bup_cantidad | int(11) | sí |  |
| seal_numero | varchar(21) | sí |  |
| do_numero | varchar(21) | sí |  |
| mcl_agente | varchar(23) | sí |  |
| chofer_id | varchar(190) | sí |  |
| deliver_hasta | varchar(41) | sí |  |
| chofer_pin | varchar(20) | sí |  |
| so_numero | varchar(24) | sí |  |
| total_piezas | int(11) | sí |  |
| transport_tipo | varchar(20) | sí |  |
| retiro_desde | varchar(49) | sí |  |
| uld_numbers | longtext | sí |  |
| so_id | bigint(20) unsigned | sí | MUL |
| so_id_origen | varchar(80) | sí |  |
| seguimiento_id | bigint(20) unsigned | sí | MUL |
| delivered_en | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| awb_numero | varchar(100) | sí |  |
| piezas | int(11) | sí |  |
| peso | double | sí |  |
| escort_nombre | varchar(20) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| extra_stops | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_entrega_seguimiento</strong> — 45 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| so_numero | varchar(24) | sí |  |
| deliver_hasta | varchar(41) | sí |  |
| cliente_nombre | varchar(31) | sí |  |
| do_numero | varchar(21) | sí |  |
| entrega_foto_urls | longtext | sí |  |
| proveedor_nombre | varchar(27) | sí |  |
| total_piezas | int(11) | sí |  |
| total_peso | decimal(18,4) | sí |  |
| bup_cantidad | int(11) | sí |  |
| transport_tipo | varchar(20) | sí |  |
| do_id | bigint(20) unsigned | sí | MUL |
| do_id_origen | varchar(80) | sí |  |
| chofer_patente | varchar(190) | sí |  |
| receiver_id | varchar(190) | sí |  |
| chofer_pin | varchar(20) | sí |  |
| so_id | bigint(20) unsigned | sí | MUL |
| so_id_origen | varchar(80) | sí |  |
| chofer_nombre | varchar(29) | sí |  |
| entrega_notas | varchar(30) | sí |  |
| retiro_desde | varchar(49) | sí |  |
| chofer_cola_id | varchar(190) | sí |  |
| proveedor_id | varchar(190) | sí |  |
| creado_en | datetime(3) | sí |  |
| receiver_nombre | varchar(33) | sí |  |
| hitos_accepted_gps | longtext | sí |  |
| hitos_accepted_timestamp | datetime(3) | sí |  |
| hitos_en_retiro_gps | longtext | sí |  |
| hitos_en_retiro_timestamp | datetime(3) | sí |  |
| hitos_loaded_gps | longtext | sí |  |
| hitos_loaded_timestamp | datetime(3) | sí |  |
| hitos_delivered_foto_urls | longtext | sí |  |
| hitos_delivered_timestamp | datetime(3) | sí |  |
| hitos_delivered_gps | longtext | sí |  |
| hitos_delivered_manual | tinyint(1) | sí |  |
| estado | varchar(21) | sí |  |
| extra_stops | longtext | sí |  |
| uld_numbers | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_facturacion_cargos</strong> — 37 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| so_id | bigint(20) unsigned | sí | MUL |
| so_id_origen | varchar(80) | sí |  |
| so_numero | varchar(24) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(42) | sí |  |
| servicio_tipo | varchar(30) | sí |  |
| descripcion | varchar(111) | sí |  |
| moneda | varchar(20) | sí |  |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| cantidad | double | sí |  |
| tarifa_precio | decimal(18,4) | sí |  |
| tarifa_unidad | varchar(24) | sí |  |
| detail | varchar(50) | sí |  |
| wr_id | bigint(20) unsigned | sí | MUL |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(45) | sí |  |
| monto | decimal(18,4) | sí |  |
| factura_id | bigint(20) unsigned | sí | MUL |
| factura_id_origen | varchar(80) | sí |  |
| factura_numero | varchar(21) | sí |  |
| estado | varchar(21) | sí |  |
| fuente | varchar(24) | sí |  |
| awb_numero | text | sí |  |
| po_numero | varchar(20) | sí |  |
| almacenaje_dias | int(11) | sí |  |
| invalidated_en | datetime(3) | sí |  |
| do_id | bigint(20) unsigned | sí | MUL |
| do_id_origen | varchar(80) | sí |  |
| do_numero | varchar(21) | sí |  |
| item_id | varchar(32) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_facturas</strong> — 46 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| factura_numero | varchar(21) | sí |  |
| so_id | bigint(20) unsigned | sí | MUL |
| so_id_origen | varchar(80) | sí |  |
| so_numero | varchar(24) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(57) | sí |  |
| cliente_direccion | varchar(57) | sí |  |
| cliente_legal_nombre | varchar(57) | sí |  |
| awb_numero | text | sí |  |
| wr_numero | varchar(190) | sí |  |
| cargo_tipo | varchar(20) | sí |  |
| cargo_modo | varchar(20) | sí |  |
| reference | varchar(105) | sí |  |
| recibido_en | datetime(3) | sí |  |
| completado_en | datetime(3) | sí |  |
| cargo_ids | longtext | sí |  |
| subtotal | decimal(18,4) | sí |  |
| descuento | double | sí |  |
| total | decimal(18,4) | sí |  |
| moneda | varchar(20) | sí |  |
| pago_plazo | varchar(24) | sí |  |
| pago_plazo_dias | int(11) | sí |  |
| vencimiento_fecha | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| emitido_en | datetime(3) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(44) | sí |  |
| enviado_en | datetime(3) | sí |  |
| enviado_hasta_cliente | tinyint(1) | sí |  |
| fuente | varchar(20) | sí |  |
| po_numero | varchar(20) | sí |  |
| factura_fecha | date | sí |  |
| ts_ts | datetime(3) | sí |  |
| pagado_en | datetime(3) | sí |  |
| anulado_en | datetime(3) | sí |  |
| unlocked_en | datetime(3) | sí |  |
| anulado_motivo | varchar(37) | sí |  |
| resealed_en | datetime(3) | sí |  |
| resealed_por_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_facturas_cargos</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| id_id | bigint(20) unsigned | sí | MUL |
| id_id_origen | varchar(80) | sí |  |
| servicio_tipo | varchar(30) | sí |  |
| descripcion | varchar(111) | sí |  |
| monto | decimal(18,4) | sí |  |
| almacenaje_dias | int(11) | sí |  |
| cantidad | double | sí |  |
| unidad | varchar(24) | sí |  |
| precio | decimal(18,4) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_facturas_change_bitacora</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| en | datetime(3) | sí |  |
| por_id | bigint(20) unsigned | sí | MUL |
| total_antes | int(11) | sí |  |
| total_despues | int(11) | sí |  |
| lineas_antes | int(11) | sí |  |
| lineas_despues | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_inspeccion_bitacoras</strong> — 25 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| so_id | bigint(20) unsigned | sí | MUL |
| so_id_origen | varchar(80) | sí |  |
| so_numero | varchar(24) | sí |  |
| servicio_item_id | varchar(32) | sí |  |
| awb_numero | varchar(22) | sí |  |
| method | varchar(20) | sí |  |
| piezas_inspected | int(11) | sí |  |
| piezas_total | int(11) | sí |  |
| resultado | varchar(20) | sí |  |
| inspector_nombre | varchar(26) | sí |  |
| inspector_correo | varchar(47) | sí |  |
| ccsf_numero | varchar(20) | sí |  |
| inspeccion_fecha | datetime(3) | sí |  |
| notas | varchar(20) | sí |  |
| foto_urls | longtext | sí |  |
| doc_urls | longtext | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(47) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_ordenes</strong> — 52 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| so_numero | varchar(24) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(40) | sí |  |
| awb_numero | varchar(100) | sí |  |
| reference | varchar(29) | sí |  |
| declared_piezas | int(11) | sí |  |
| declared_peso | double | sí |  |
| cargo_descripcion | varchar(86) | sí |  |
| cargo_tipo | varchar(20) | sí |  |
| cargo_modo | varchar(20) | sí |  |
| notas | varchar(100) | sí |  |
| wr_id | bigint(20) unsigned | sí | MUL |
| chofer_nombre | varchar(39) | sí |  |
| chofer_license | varchar(28) | sí |  |
| chofer_foto_url | varchar(190) | sí |  |
| counter_agente | varchar(47) | sí |  |
| checked_in_en | datetime(3) | sí |  |
| recibido_en | datetime(3) | sí |  |
| billed_en | datetime(3) | sí |  |
| creado_por | varchar(47) | sí |  |
| creado_en | datetime(3) | sí |  |
| completado_en | datetime(3) | sí |  |
| do_id | bigint(20) unsigned | sí | MUL |
| do_numero | varchar(21) | sí |  |
| global_estado | varchar(21) | sí |  |
| pod_receiver_id | varchar(27) | sí |  |
| pod_foto_url | varchar(190) | sí |  |
| pod_en | datetime(3) | sí |  |
| pod_notas | varchar(47) | sí |  |
| pod_por | varchar(45) | sí |  |
| pod_receiver | varchar(41) | sí |  |
| ccsf_url | text | sí |  |
| transport_only | tinyint(1) | sí |  |
| transport_tipo | varchar(20) | sí |  |
| bup_cantidad | int(11) | sí |  |
| uld_numbers | longtext | sí |  |
| retiro_desde | varchar(49) | sí |  |
| deliver_hasta | varchar(128) | sí |  |
| do_ids | longtext | sí |  |
| borrado_por | varchar(38) | sí |  |
| borrado_en | datetime(3) | sí |  |
| cerrado_en | datetime(3) | sí |  |
| cerrado_por | varchar(38) | sí |  |
| extra_stops | longtext | sí |  |
| tarifa_only | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_ordenes_cargo_lineas</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| awb | varchar(22) | sí |  |
| reference | varchar(22) | sí |  |
| origen_id | varchar(26) | sí |  |
| peso_kg | int(11) | sí |  |
| nota | varchar(21) | sí |  |
| piezas | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_ordenes_desarmado_awbs</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| awb_numero | varchar(22) | sí |  |
| confirmed | tinyint(1) | sí |  |
| peso_kg | int(11) | sí |  |
| recibido_peso_kg | int(11) | sí |  |
| recibido_piezas | int(11) | sí |  |
| piezas | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_ordenes_documentos</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| origen_id | varchar(32) | sí |  |
| nombre_archivo | varchar(97) | sí |  |
| subido_por | varchar(47) | sí |  |
| almacenaje_path | varchar(139) | sí |  |
| subido_en | datetime(3) | sí |  |
| url | text | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_ordenes_servicio_items</strong> — 23 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| cantidad | varchar(190) | sí |  |
| notas | varchar(35) | sí |  |
| method | varchar(20) | sí |  |
| informe_pdf_url | varchar(190) | sí |  |
| estado | varchar(21) | sí |  |
| deliver_hasta | varchar(128) | sí |  |
| do_id | bigint(20) unsigned | sí | MUL |
| started_en | datetime(3) | sí |  |
| retiro_desde | varchar(64) | sí |  |
| inspeccion_bitacora_id | bigint(20) unsigned | sí | MUL |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| scheduled_en | varchar(190) | sí |  |
| completado_en | datetime(3) | sí |  |
| certificado_url | varchar(190) | sí |  |
| completado_por | varchar(47) | sí |  |
| tipo | varchar(30) | sí |  |
| location | varchar(44) | sí |  |
| origen_id | varchar(32) | sí |  |
| do_numero | varchar(21) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_ordenes_transport_servicios</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(38) | sí |  |
| cantidad | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_ordenes_wr_servicios</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(32) | sí |  |
| cantidad | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>bodega_tarifa_tarifario</strong> — 25 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(41) | sí |  |
| facturacion_event | varchar(20) | sí |  |
| servicio_tipo | varchar(27) | sí |  |
| cargo_modo | varchar(20) | sí |  |
| unidad | varchar(24) | sí |  |
| precio | decimal(18,4) | sí |  |
| moneda | varchar(20) | sí |  |
| minimo_cargo | int(11) | sí |  |
| free_dias | int(11) | sí |  |
| overage_precio | int(11) | sí |  |
| cycle_dias | int(11) | sí |  |
| compare_unidad | varchar(20) | sí |  |
| compare_precio | int(11) | sí |  |
| compare_logic | varchar(20) | sí |  |
| extra_stop_recargo | int(11) | sí |  |
| activo | tinyint(1) | sí |  |
| sort_orden | int(11) | sí |  |
| remarks | varchar(67) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>clientes_firebase</strong> — 35 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| registro_principal_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(32) | sí |  |
| booking_tipo | varchar(20) | sí |  |
| transportation_habilitado | tinyint(1) | sí |  |
| activo | tinyint(1) | sí |  |
| creado_en | datetime(3) | sí |  |
| ccsssp_short_nombre | varchar(35) | sí |  |
| ccsssp_format | varchar(20) | sí |  |
| ccsssp_logo_right_url | varchar(83) | sí |  |
| ccsssp_telefono | varchar(27) | sí |  |
| ccsssp_correo | varchar(43) | sí |  |
| ccsssp_firma_url | varchar(86) | sí |  |
| ccsssp_tsa_numero | varchar(20) | sí |  |
| ccsssp_logo_url | varchar(85) | sí |  |
| ccsssp_empresa_nombre | varchar(35) | sí |  |
| ccsssp_representante_nombre | varchar(25) | sí |  |
| ccsssp_direccion | varchar(60) | sí |  |
| iac_modo | varchar(20) | sí |  |
| retiro_pedido_only | tinyint(1) | sí |  |
| facturacion | longtext | sí |  |
| notify_correos | longtext | sí |  |
| bulk_docs_upload_habilitado | tinyint(1) | sí |  |
| bulk_docs_precheck_high | tinyint(1) | sí |  |
| bulk_docs_require_pdf | tinyint(1) | sí |  |
| bulk_docs_excel_is_import_man | tinyint(1) | sí |  |
| skids | longtext | sí |  |
| uld_control_acceso | tinyint(1) | sí |  |
| requires_agente | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>clientes_firebase_contactos</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| nombre | varchar(38) | sí |  |
| correo | varchar(43) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>documentos</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| documentable_type | varchar(40) | no | MUL |
| documentable_id | bigint(20) unsigned | no |  |
| tipo | varchar(40) | no |  |
| version | int(10) unsigned | no |  |
| nombre_original | varchar(190) | no |  |
| ruta | varchar(255) | no |  |
| mime | varchar(100) | sí |  |
| tamano_bytes | bigint(20) unsigned | no |  |
| hash_sha256 | char(64) | no |  |
| estado_id | bigint(20) unsigned | no | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_cargos</strong> — 55 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| booking_id | bigint(20) unsigned | sí | MUL |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| awb_index | int(11) | sí |  |
| facturacion_unidad_id | bigint(20) unsigned | sí | MUL |
| facturacion_unidad_id_origen | varchar(80) | sí |  |
| scope | varchar(20) | sí |  |
| awb_1st_leg | varchar(35) | sí |  |
| awb_2nd_leg | varchar(82) | sí |  |
| mawb_numero | varchar(22) | sí |  |
| booking_tipo | varchar(20) | sí |  |
| cargo_tipo | varchar(23) | sí |  |
| piezas | int(11) | sí |  |
| peso | double | sí |  |
| cobrable_peso | decimal(18,4) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(29) | sí |  |
| aerolinea | varchar(95) | sí |  |
| vuelo_numero | varchar(37) | sí |  |
| fuente | varchar(25) | sí |  |
| added_por | varchar(45) | sí |  |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| despachado_en | datetime(3) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(45) | sí |  |
| moneda | varchar(20) | sí |  |
| minimo_cargo_applied | tinyint(1) | sí |  |
| cargo_nombre | varchar(67) | sí |  |
| descripcion | varchar(134) | sí |  |
| unidad | varchar(20) | sí |  |
| cantidad | double | sí |  |
| tarifa | decimal(18,4) | sí |  |
| total | decimal(18,4) | sí |  |
| factura_id | bigint(20) unsigned | sí | MUL |
| estado | varchar(20) | sí |  |
| freight_tarifa_id | bigint(20) unsigned | sí | MUL |
| freight_excepcion_id | bigint(20) unsigned | sí | MUL |
| flete_minimo | varchar(190) | sí |  |
| flete_sin_tarifa | varchar(190) | sí |  |
| flete_desglose | longtext | sí |  |
| minimo_waived_motivo | text | sí |  |
| minimo_waived_minimo | int(11) | sí |  |
| minimo_waived_por_id | bigint(20) unsigned | sí | MUL |
| minimo_waived_cuando | datetime(3) | sí |  |
| tarifa_ajustado_tarifa | decimal(18,4) | sí |  |
| tarifa_ajustado_tarifa_tarifa | decimal(18,4) | sí |  |
| tarifa_ajustado_por_id | bigint(20) unsigned | sí | MUL |
| tarifa_ajustado_cuando | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_cliente_notices</strong> — 28 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(24) | sí |  |
| activo | tinyint(1) | sí |  |
| concepto_factura | varchar(24) | sí |  |
| tarifa_kg | decimal(18,4) | sí |  |
| porcentaje_costo | int(11) | sí |  |
| cargo_activo | tinyint(1) | sí |  |
| cargo_nombre | varchar(21) | sí |  |
| cargo_desde | int(11) | sí |  |
| cargo_hasta | int(11) | sí |  |
| cargo_combustible | int(11) | sí |  |
| vigente_desde | date | sí |  |
| revision_meses | int(11) | sí |  |
| firmante_nombre | varchar(22) | sí |  |
| firmante_cargo | varchar(33) | sí |  |
| firmante_telefono | varchar(22) | sí |  |
| titulo_alza | varchar(46) | sí |  |
| cuerpo_alza | text | sí |  |
| titulo_baja | varchar(56) | sí |  |
| cuerpo_baja | text | sí |  |
| actualizado_en | datetime(3) | sí |  |
| origen_actualizado_por_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_credito_notas</strong> — 25 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| modulo | varchar(20) | sí |  |
| factura_collection | varchar(22) | sí |  |
| factura_id | bigint(20) unsigned | sí | MUL |
| factura_numero | varchar(21) | sí |  |
| cliente_nombre | varchar(22) | sí |  |
| nc_numero | varchar(20) | sí |  |
| issue_fecha | date | sí |  |
| monto | decimal(18,4) | sí |  |
| motivo | varchar(101) | sí |  |
| tipo | varchar(24) | sí |  |
| factura_ya_corregida | tinyint(1) | sí |  |
| aplicada_a | varchar(21) | sí |  |
| factura_total_en_issue | decimal(18,4) | sí |  |
| estado | varchar(20) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(42) | sí |  |
| anulado_en | varchar(190) | sí |  |
| anulado_por | varchar(190) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_facturas</strong> — 46 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| factura_numero | varchar(21) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(29) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| vuelo_numero | varchar(37) | sí |  |
| aerolinea | varchar(95) | sí |  |
| facturar_hasta_nombre | varchar(45) | sí |  |
| facturar_hasta_direccion | varchar(60) | sí |  |
| cuenta_numero | varchar(20) | sí |  |
| reference | varchar(166) | sí |  |
| cargo_ids | longtext | sí |  |
| linea_cantidad | int(11) | sí |  |
| subtotal | decimal(18,4) | sí |  |
| impuesto | int(11) | sí |  |
| ajuste_clase | varchar(20) | sí |  |
| ajuste_calc | varchar(20) | sí |  |
| ajuste_value | int(11) | sí |  |
| ajuste_monto | decimal(18,4) | sí |  |
| ajuste_nota | varchar(20) | sí |  |
| total | decimal(18,4) | sí |  |
| nota | varchar(120) | sí |  |
| moneda | varchar(20) | sí |  |
| fecha | date | sí |  |
| vencimiento_fecha | date | sí |  |
| pago_plazo_etiqueta | varchar(20) | sí |  |
| estado | varchar(20) | sí |  |
| pdf_url | varchar(190) | sí |  |
| enviado_en | datetime(3) | sí |  |
| pagado_en | varchar(190) | sí |  |
| creado_en | datetime(3) | sí |  |
| origen_creado_por_id | bigint(20) unsigned | sí | MUL |
| redondeo_flete_monto | decimal(18,4) | sí |  |
| subtotal_cargos | decimal(18,4) | sí |  |
| facturacion_review_dismissed_en | datetime(3) | sí |  |
| facturacion_review_dismissed_por_id | bigint(20) unsigned | sí | MUL |
| facturacion_review_needed | tinyint(1) | sí |  |
| manual | tinyint(1) | sí |  |
| facturacion_review_automatico_cleared_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_facturas_facturacion_review_details</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| tipo | varchar(30) | sí |  |
| old_value | double | sí |  |
| new_value | double | sí |  |
| descripcion | varchar(76) | sí |  |
| awb_numero | varchar(30) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_facturas_redondeo_flete</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| descripcion | varchar(37) | sí |  |
| guias | int(11) | sí |  |
| cantidad | int(11) | sí |  |
| exacto | double | sí |  |
| tarifa_promedio | decimal(18,4) | sí |  |
| tarifa | decimal(18,4) | sí |  |
| monto | decimal(18,4) | sí |  |
| diferencia | double | sí |  |
| tarifa_calculado | decimal(18,4) | sí |  |
| tarifa_manual_por_id | bigint(20) unsigned | sí | MUL |
| tarifa_manual_cuando | datetime(3) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_freight_tarifas</strong> — 21 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| aerolinea | varchar(20) | sí |  |
| destino | varchar(20) | sí |  |
| vuelo_tipo | varchar(20) | sí |  |
| tarifa_per_kg | decimal(18,4) | sí |  |
| minimo_per_awb | int(11) | sí |  |
| activo | tinyint(1) | sí |  |
| creado_en | datetime(3) | sí |  |
| origen_creado_por_id | bigint(20) unsigned | sí | MUL |
| cargo_tipo | varchar(23) | sí |  |
| premium_per_kg | int(11) | sí |  |
| origen_actualizado_por_id | bigint(20) unsigned | sí | MUL |
| all_in_per_kg | double | sí |  |
| actualizado_en | datetime(3) | sí |  |
| combustible_recargo_per_kg | decimal(18,4) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_freight_tarifa_excepciones</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| tarifa_per_kg | decimal(18,4) | sí |  |
| combustible_recargo_per_kg | int(11) | sí |  |
| all_in_per_kg | double | sí |  |
| minimo_per_awb | int(11) | sí |  |
| activo | tinyint(1) | sí |  |
| cliente_nombre | varchar(29) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| premium_per_kg | double | sí |  |
| actualizado_por | varchar(38) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_freight_tarifa_historial</strong> — 22 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| tipo | varchar(26) | sí |  |
| accion | varchar(20) | sí |  |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| tarifa_id_origen | varchar(80) | sí |  |
| excepcion_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(29) | sí |  |
| ruta | varchar(37) | sí |  |
| antes | longtext | sí |  |
| despues | longtext | sí |  |
| motivo | varchar(83) | sí |  |
| por_id | bigint(20) unsigned | sí | MUL |
| por_uid_id | bigint(20) unsigned | sí | MUL |
| cuando | datetime(3) | sí |  |
| cuando_servidor_ts | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_freight_tarifa_historial_cambios</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| campo | varchar(31) | sí |  |
| antes | double | sí |  |
| despues | double | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_profiles</strong> — 23 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(22) | sí |  |
| empresa_legal_nombre | varchar(27) | sí |  |
| facturacion_direccion | varchar(50) | sí |  |
| cuenta_numero | varchar(20) | sí |  |
| impuesto_id | varchar(20) | sí |  |
| pago_plazo_dias | int(11) | sí |  |
| pago_plazo_etiqueta | varchar(20) | sí |  |
| pago_plazo_desde | varchar(20) | sí |  |
| aerolinea_excepciones | longtext | sí |  |
| habilitado_manual_tarifas | longtext | sí |  |
| contactos | longtext | sí |  |
| cargo_visibility_habilitado | tinyint(1) | sí |  |
| observaciones | varchar(20) | sí |  |
| activo | tinyint(1) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_profiles_automatico_cargos</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| nombre | varchar(20) | sí |  |
| descripcion | varchar(20) | sí |  |
| tarifa | int(11) | sí |  |
| unidad | varchar(20) | sí |  |
| minimo_cargo | varchar(190) | sí |  |
| condicion | varchar(20) | sí |  |
| activo | tinyint(1) | sí |  |
| sort_orden | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_tarifa_cierre</strong> — 22 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| vuelo_numero | varchar(20) | sí |  |
| cliente_nombre | varchar(29) | sí |  |
| descripcion | varchar(37) | sí |  |
| tarifa_anterior | decimal(18,4) | sí |  |
| tarifa_nuevo | decimal(18,4) | sí |  |
| tarifa_calculado | decimal(18,4) | sí |  |
| cantidad | int(11) | sí |  |
| exacto | double | sí |  |
| monto_anterior | decimal(18,4) | sí |  |
| monto_nuevo | decimal(18,4) | sí |  |
| por_id | bigint(20) unsigned | sí | MUL |
| cuando | datetime(3) | sí |  |
| motivo | varchar(28) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_tarifa_cliente_excepciones</strong> — 20 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(22) | sí |  |
| aerolinea | varchar(190) | sí |  |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| tarifa_id_origen | varchar(80) | sí |  |
| tarifa_nombre | varchar(44) | sí |  |
| category | varchar(24) | sí |  |
| unidad | varchar(20) | sí |  |
| precio | decimal(18,4) | sí |  |
| minimo_cargo | int(11) | sí |  |
| activo | tinyint(1) | sí |  |
| is_custom | tinyint(1) | sí |  |
| remarks | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>fact_tarifa_tarifario</strong> — 20 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(36) | sí |  |
| category | varchar(25) | sí |  |
| unidad | varchar(27) | sí |  |
| precio | decimal(18,4) | sí |  |
| moneda | varchar(20) | sí |  |
| minimo_cargo | int(11) | sí |  |
| free_periodo_dias | int(11) | sí |  |
| included_cantidad | int(11) | sí |  |
| overage_precio | int(11) | sí |  |
| activo | tinyint(1) | sí |  |
| sort_orden | int(11) | sí |  |
| remarks | varchar(33) | sí |  |
| cliente_excepciones | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_airfreight_iac_config</strong> — 118 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| awb_prefix_left_tamano | int(11) | sí |  |
| awb_prefix_left_x | double | sí |  |
| awb_prefix_left_y | double | sí |  |
| awb_origen_left_y | double | sí |  |
| awb_origen_left_x | double | sí |  |
| awb_origen_left_tamano | int(11) | sí |  |
| awb_serial_left_y | double | sí |  |
| awb_serial_left_tamano | int(11) | sí |  |
| awb_serial_left_x | double | sí |  |
| awb_numero_y | double | sí |  |
| awb_numero_tamano | int(11) | sí |  |
| awb_numero_x | double | sí |  |
| aerolinea_info_x | double | sí |  |
| aerolinea_info_lineh | int(11) | sí |  |
| aerolinea_info_y | int(11) | sí |  |
| aerolinea_info_tamano | int(11) | sí |  |
| embarcador_lineh | int(11) | sí |  |
| embarcador_x | double | sí |  |
| embarcador_tamano | int(11) | sí |  |
| embarcador_y | double | sí |  |
| consignatario_y | double | sí |  |
| consignatario_tamano | int(11) | sí |  |
| consignatario_x | int(11) | sí |  |
| consignatario_lineh | int(11) | sí |  |
| agente_nombre_tamano | int(11) | sí |  |
| agente_nombre_x | int(11) | sí |  |
| agente_nombre_y | double | sí |  |
| agente_addr_x | double | sí |  |
| agente_addr_tamano | double | sí |  |
| agente_addr_y | double | sí |  |
| agente_city_x | double | sí |  |
| agente_city_tamano | double | sí |  |
| agente_city_y | double | sí |  |
| accounting_tamano | int(11) | sí |  |
| accounting_y | int(11) | sí |  |
| accounting_x | double | sí |  |
| iata_code | longtext | sí |  |
| cuenta_no_y | int(11) | sí |  |
| cuenta_no_tamano | int(11) | sí |  |
| cuenta_no_x | double | sí |  |
| departure_x | double | sí |  |
| departure_y | double | sí |  |
| departure_tamano | int(11) | sí |  |
| reference_x | int(11) | sí |  |
| reference_tamano | int(11) | sí |  |
| reference_y | double | sí |  |
| hasta_iata_tamano | double | sí |  |
| hasta_iata_y | int(11) | sí |  |
| hasta_iata_x | double | sí |  |
| por_primero_x | double | sí |  |
| por_primero_y | int(11) | sí |  |
| por_primero_tamano | double | sí |  |
| chgs_code_x | double | sí |  |
| chgs_code_tamano | int(11) | sí |  |
| chgs_code_y | double | sí |  |
| ppd_x1_x | double | sí |  |
| ppd_x1_y | double | sí |  |
| ppd_x1_tamano | int(11) | sí |  |
| ppd_x2_x | int(11) | sí |  |
| ppd_x2_tamano | int(11) | sí |  |
| ppd_x2_y | double | sí |  |
| coll_x1_y | double | sí |  |
| coll_x1_x | double | sí |  |
| coll_x1_tamano | int(11) | sí |  |
| coll_x2_tamano | int(11) | sí |  |
| coll_x2_y | double | sí |  |
| coll_x2_x | double | sí |  |
| decl_customs_x | int(11) | sí |  |
| decl_customs_tamano | double | sí |  |
| decl_customs_y | int(11) | sí |  |
| dest_aeropuerto_tamano | int(11) | sí |  |
| dest_aeropuerto_x | int(11) | sí |  |
| dest_aeropuerto_y | double | sí |  |
| vuelo_fecha_x | double | sí |  |
| vuelo_fecha_y | double | sí |  |
| vuelo_fecha_tamano | double | sí |  |
| insurance_y | double | sí |  |
| insurance_tamano | int(11) | sí |  |
| insurance_x | double | sí |  |
| cargo_piezas_y | double | sí |  |
| cargo_piezas_tamano | int(11) | sí |  |
| cargo_piezas_x | double | sí |  |
| cargo_gw_y | int(11) | sí |  |
| cargo_gw_x | double | sí |  |
| cargo_gw_tamano | int(11) | sí |  |
| cargo_chw_y | double | sí |  |
| cargo_chw_x | double | sí |  |
| cargo_chw_tamano | int(11) | sí |  |
| cargo_tarifa_tamano | int(11) | sí |  |
| cargo_tarifa_x | double | sí |  |
| cargo_tarifa_y | int(11) | sí |  |
| cargo_total_tamano | int(11) | sí |  |
| cargo_total_x | double | sí |  |
| cargo_total_y | double | sí |  |
| cargo_goods_y | double | sí |  |
| cargo_goods_tamano | int(11) | sí |  |
| cargo_goods_x | double | sí |  |
| totals_piezas_tamano | int(11) | sí |  |
| totals_piezas_x | double | sí |  |
| totals_piezas_y | double | sí |  |
| totals_gw_tamano | int(11) | sí |  |
| totals_gw_y | double | sí |  |
| totals_gw_x | double | sí |  |
| totals_total_y | int(11) | sí |  |
| totals_total_tamano | int(11) | sí |  |
| totals_total_x | int(11) | sí |  |
| prepaid_wt_x | double | sí |  |
| prepaid_wt_y | double | sí |  |
| prepaid_wt_tamano | int(11) | sí |  |
| origen_actualizado_por_id | bigint(20) unsigned | sí | MUL |
| datos_adicionales | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_airfreight_iac_config_aerolinea_accounts</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| awb_range_inicio | varchar(20) | sí |  |
| activo | tinyint(1) | sí |  |
| proximo_awb | varchar(20) | sí |  |
| aerolinea_direccion | varchar(51) | sí |  |
| awb_range_fin | varchar(20) | sí |  |
| cuenta_numero | varchar(22) | sí |  |
| aerolinea_nombre | varchar(30) | sí |  |
| prefix | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_airfreight_iac_config_authorized_reps</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| firma_url | text | sí |  |
| is_default | tinyint(1) | sí |  |
| titulo | varchar(25) | sí |  |
| nombre | varchar(25) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_alertas</strong> — 20 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(27) | sí |  |
| awb_1st | varchar(37) | sí |  |
| alerta_tipo | varchar(38) | sí |  |
| mensaje | text | sí |  |
| estado | varchar(20) | sí |  |
| creado_en | longtext | sí |  |
| awb_2nd | varchar(22) | sí |  |
| vuelo_numero | varchar(33) | sí |  |
| system_vuelo | varchar(23) | sí |  |
| etd | varchar(190) | sí |  |
| resolved_por | varchar(25) | sí |  |
| resolved_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_alertas_diffs</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| field | varchar(23) | sí |  |
| new_value | varchar(190) | sí |  |
| old_value | varchar(190) | sí |  |
| system | varchar(190) | sí |  |
| hoja | varchar(190) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_configs</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| actualizado_en | datetime(3) | sí |  |
| reader | varchar(20) | sí |  |
| creado_en | datetime(3) | sí |  |
| spreadsheet_id | varchar(54) | sí |  |
| booking_tipo | varchar(20) | sí |  |
| cliente_nombre | varchar(27) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| habilitado | tinyint(1) | sí |  |
| prueba_corrida | tinyint(1) | sí |  |
| barrido_huerfanos | varchar(20) | sí |  |
| tab_nombre_pattern | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_corridas</strong> — 44 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(27) | sí |  |
| reader | varchar(20) | sí |  |
| reglas | varchar(20) | sí |  |
| corrida_en | datetime(3) | sí |  |
| runtime_cuenta | varchar(60) | sí |  |
| tab_nombre | varchar(39) | sí |  |
| header_row | int(11) | sí |  |
| columns_found | int(11) | sí |  |
| rows_parsed | int(11) | sí |  |
| bookings | int(11) | sí |  |
| issues | int(11) | sí |  |
| issues_por_estado_incompleta | int(11) | sí |  |
| issues_por_estado_descartada | int(11) | sí |  |
| avisos_al_cliente | int(11) | sí |  |
| prueba_corrida | tinyint(1) | sí |  |
| estado | varchar(20) | sí |  |
| duration_ms | int(11) | sí |  |
| comentarios_escritos | int(11) | sí |  |
| comentarios_salteados | int(11) | sí |  |
| rows_checked | int(11) | sí |  |
| changes_detected | int(11) | sí |  |
| holds_sincronizado | int(11) | sí |  |
| changes_applied | int(11) | sí |  |
| alertas_generated | int(11) | sí |  |
| cells_written_back | int(11) | sí |  |
| circuit_broken | tinyint(1) | sí |  |
| cb_vuelos_creado | int(11) | sí |  |
| cb_awbs_moved | int(11) | sí |  |
| cb_gate_blocks | int(11) | sí |  |
| empty_vuelos_cleaned | int(11) | sí |  |
| resumen | longtext | sí |  |
| total_cambios | int(11) | sí |  |
| total_alertas | int(11) | sí |  |
| corregidas_por_mcl | int(11) | sí |  |
| huerfanos | longtext | sí |  |
| errores | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_corridas_escrituras</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| booking_id | bigint(20) unsigned | sí | MUL |
| booking_id_origen | varchar(80) | sí |  |
| accion | varchar(32) | sí |  |
| lineas | int(11) | sí |  |
| cambios | int(11) | sí |  |
| frenadas | int(11) | sí |  |
| error | varchar(190) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_corridas_tab_col_maps</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| tab | varchar(24) | sí |  |
| colmap | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_global</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cb_max_gate_blocks | int(11) | sí |  |
| cb_max_moves | int(11) | sí |  |
| cb_max_vuelos | int(11) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| actualizado_por | varchar(51) | sí |  |
| prueba_corrida | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_instantaneas</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| tab_nombre | varchar(31) | sí |  |
| row_hashes | longtext | sí |  |
| row_cantidad | int(11) | sí |  |
| ultimo_sincronizacion_en_ts | datetime(3) | sí |  |
| ultimo_changed_en_ts | datetime(3) | sí |  |
| ultimo_checked_en_ts | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_pedidos</strong> — 17 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| requested_por | varchar(44) | sí |  |
| requested_en | datetime(3) | sí |  |
| started_en | datetime(3) | sí |  |
| finished_en | datetime(3) | sí |  |
| total_alertas | int(11) | sí |  |
| total_changes | int(11) | sí |  |
| estado | varchar(20) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| resumen | longtext | sí |  |
| creado_en_ts | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_prueba_corridas</strong> — 17 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(27) | sí |  |
| corrida_en | datetime(3) | sí |  |
| summary_would_create_vuelos | int(11) | sí |  |
| summary_would_move_awbs | int(11) | sí |  |
| summary_would_add_awbs | int(11) | sí |  |
| summary_would_remove_awbs | int(11) | sí |  |
| summary_would_delete_empty_vuelos | int(11) | sí |  |
| reader | varchar(20) | sí |  |
| tab_nombre | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_prueba_corridas_16n8ce</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| vuelo_numero | varchar(20) | sí |  |
| vuelo_numero_raw | varchar(20) | sí |  |
| aerolinea | varchar(20) | sí |  |
| etd | varchar(190) | sí |  |
| cutoff | varchar(190) | sí |  |
| destino_id | varchar(20) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(27) | sí |  |
| booking_tipo | varchar(20) | sí |  |
| awb_lineas | longtext | sí |  |
| trace | longtext | sí |  |
| cliente_notas | varchar(23) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_prueba_corridas_avisos</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| tipo | varchar(20) | sí |  |
| fila | int(11) | sí |  |
| columna | varchar(20) | sí |  |
| texto | varchar(88) | sí |  |
| pintar | varchar(190) | sí |  |
| estado | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_prueba_corridas_issues</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| filas | longtext | sí |  |
| motivo | varchar(83) | sí |  |
| codigo | varchar(24) | sí |  |
| datos_awb1 | varchar(22) | sí |  |
| sugerencia | varchar(66) | sí |  |
| estado | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_prueba_corridas_k1l9s8</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| tipo | varchar(36) | sí |  |
| vuelo_numero | varchar(20) | sí |  |
| etd | datetime(3) | sí |  |
| awb | varchar(22) | sí |  |
| desde | varchar(20) | sí |  |
| hasta | varchar(20) | sí |  |
| vuelo_action | varchar(22) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_hoja_sincronizacion_vuelo_auditoria</strong> — 25 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| tipo | varchar(34) | sí |  |
| fn | varchar(28) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| vuelo_numero | varchar(25) | sí |  |
| etd | varchar(190) | sí |  |
| aerolinea | varchar(95) | sí |  |
| creado_en_ts | datetime(3) | sí |  |
| dest | longtext | sí |  |
| disparador_awb | varchar(22) | sí |  |
| deliverto_raw | varchar(20) | sí |  |
| step | varchar(20) | sí |  |
| etd_anterior | date | sí |  |
| candidates_cantidad | int(11) | sí |  |
| motivo | varchar(29) | sí |  |
| requested_etd | datetime(3) | sí |  |
| current_etd | datetime(3) | sí |  |
| candidate_etd | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_iac_config</strong> — 118 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| embarcador_lineh | int(11) | sí |  |
| embarcador_x | double | sí |  |
| embarcador_y | double | sí |  |
| embarcador_tamano | int(11) | sí |  |
| consignatario_y | double | sí |  |
| consignatario_x | int(11) | sí |  |
| consignatario_lineh | int(11) | sí |  |
| consignatario_tamano | int(11) | sí |  |
| agente_nombre_y | double | sí |  |
| agente_nombre_tamano | int(11) | sí |  |
| agente_nombre_x | double | sí |  |
| agente_addr_tamano | int(11) | sí |  |
| agente_addr_x | double | sí |  |
| agente_addr_y | double | sí |  |
| agente_city_x | int(11) | sí |  |
| agente_city_y | int(11) | sí |  |
| agente_city_tamano | int(11) | sí |  |
| accounting_x | double | sí |  |
| accounting_tamano | int(11) | sí |  |
| accounting_y | double | sí |  |
| iata_code_y | double | sí |  |
| iata_code_tamano | int(11) | sí |  |
| iata_code_x | double | sí |  |
| cuenta_no_tamano | int(11) | sí |  |
| cuenta_no_y | double | sí |  |
| cuenta_no_x | double | sí |  |
| departure_x | int(11) | sí |  |
| departure_y | double | sí |  |
| departure_tamano | int(11) | sí |  |
| reference_tamano | int(11) | sí |  |
| reference_y | double | sí |  |
| reference_x | int(11) | sí |  |
| hasta_iata_x | double | sí |  |
| hasta_iata_tamano | int(11) | sí |  |
| hasta_iata_y | int(11) | sí |  |
| por_primero_tamano | int(11) | sí |  |
| por_primero_x | double | sí |  |
| por_primero_y | double | sí |  |
| chgs_code_tamano | int(11) | sí |  |
| chgs_code_x | double | sí |  |
| chgs_code_y | int(11) | sí |  |
| ppd_x1_tamano | int(11) | sí |  |
| ppd_x1_y | int(11) | sí |  |
| ppd_x1_x | double | sí |  |
| ppd_x2_y | int(11) | sí |  |
| ppd_x2_tamano | int(11) | sí |  |
| ppd_x2_x | double | sí |  |
| coll_x1_tamano | int(11) | sí |  |
| coll_x1_y | double | sí |  |
| coll_x1_x | double | sí |  |
| coll_x2_tamano | int(11) | sí |  |
| coll_x2_x | int(11) | sí |  |
| coll_x2_y | int(11) | sí |  |
| decl_customs_x | double | sí |  |
| decl_customs_tamano | double | sí |  |
| decl_customs_y | int(11) | sí |  |
| dest_aeropuerto_x | double | sí |  |
| dest_aeropuerto_y | double | sí |  |
| dest_aeropuerto_tamano | int(11) | sí |  |
| vuelo_fecha_y | double | sí |  |
| vuelo_fecha_x | int(11) | sí |  |
| vuelo_fecha_tamano | double | sí |  |
| insurance_x | int(11) | sí |  |
| insurance_tamano | double | sí |  |
| insurance_y | double | sí |  |
| cargo_piezas_y | int(11) | sí |  |
| cargo_piezas_x | double | sí |  |
| cargo_piezas_tamano | int(11) | sí |  |
| cargo_gw_tamano | int(11) | sí |  |
| cargo_gw_y | double | sí |  |
| cargo_gw_x | int(11) | sí |  |
| cargo_rc_tamano | int(11) | sí |  |
| cargo_rc_x | double | sí |  |
| cargo_rc_y | double | sí |  |
| cargo_chw_tamano | int(11) | sí |  |
| cargo_chw_x | int(11) | sí |  |
| cargo_chw_y | double | sí |  |
| cargo_tarifa_tamano | int(11) | sí |  |
| cargo_tarifa_x | double | sí |  |
| cargo_tarifa_y | double | sí |  |
| cargo_total_y | double | sí |  |
| cargo_total_x | int(11) | sí |  |
| cargo_total_tamano | int(11) | sí |  |
| cargo_goods_tamano | int(11) | sí |  |
| cargo_goods_x | double | sí |  |
| cargo_goods_y | int(11) | sí |  |
| totals_piezas_y | double | sí |  |
| totals_piezas_x | double | sí |  |
| totals_piezas_tamano | int(11) | sí |  |
| totals_gw_tamano | int(11) | sí |  |
| totals_gw_y | int(11) | sí |  |
| totals_gw_x | int(11) | sí |  |
| totals_total_tamano | int(11) | sí |  |
| totals_total_x | double | sí |  |
| totals_total_y | double | sí |  |
| prepaid_wt_y | double | sí |  |
| prepaid_wt_x | double | sí |  |
| prepaid_wt_tamano | int(11) | sí |  |
| total_prepaid_x | double | sí |  |
| total_prepaid_tamano | int(11) | sí |  |
| total_prepaid_y | double | sí |  |
| embarcador_agente_tamano | int(11) | sí |  |
| embarcador_agente_x | int(11) | sí |  |
| embarcador_agente_y | int(11) | sí |  |
| representante_nombre_y | double | sí |  |
| representante_nombre_x | int(11) | sí |  |
| representante_nombre_tamano | int(11) | sí |  |
| carrier_agente_tamano | int(11) | sí |  |
| carrier_agente_y | int(11) | sí |  |
| carrier_agente_x | double | sí |  |
| datos_adicionales | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_seguimiento_config</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| ultimo_corrida | datetime(3) | sí |  |
| ultimo_corrida_stats_batched | int(11) | sí |  |
| ultimo_corrida_stats_total | int(11) | sí |  |
| ultimo_corrida_stats_errores | int(11) | sí |  |
| ultimo_corrida_stats_success | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_seguimiento_config_ultimo_corrida_debug</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| prefix | varchar(20) | sí |  |
| awb | varchar(22) | sí |  |
| modo | varchar(20) | sí |  |
| resultstatus | varchar(20) | sí |  |
| resultlegs | int(11) | sí |  |
| resultflight | varchar(20) | sí |  |
| url | varchar(64) | sí |  |
| error | varchar(51) | sí |  |
| snippet | text | sí |  |
| tables | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_seguimiento_config_ultimo_corrida_errores</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| awb | varchar(22) | sí |  |
| error | varchar(51) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_transport_hoja_alertas</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| alerta_tipo | varchar(33) | sí |  |
| estado | varchar(20) | sí |  |
| mensaje | text | sí |  |
| creado_en_ts | datetime(3) | sí |  |
| called_por_id | bigint(20) unsigned | sí | MUL |
| spreadsheet_id | varchar(54) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_transport_hoja_config</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| firm_code | varchar(20) | sí |  |
| window_dias_back | int(11) | sí |  |
| tab_nombre | varchar(20) | sí |  |
| spreadsheet_id | varchar(54) | sí |  |
| habilitado | tinyint(1) | sí |  |
| deliver_hasta_default | varchar(20) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| window_dias_fwd | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_transport_hoja_corridas</strong> — 47 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| corrida_en | datetime(3) | sí |  |
| disparador | varchar(21) | sí |  |
| triggered_por | varchar(44) | sí |  |
| estado | varchar(20) | sí |  |
| prueba_corrida | tinyint(1) | sí |  |
| fuente_rows | int(11) | sí |  |
| hoja_rows | int(11) | sí |  |
| appended | longtext | sí |  |
| actualizado | longtext | sí |  |
| unchanged | int(11) | sí |  |
| cells_written | int(11) | sí |  |
| skipped_recibido | int(11) | sí |  |
| skipped_no_awb | int(11) | sí |  |
| duplicates_found | longtext | sí |  |
| columns_unmapped | longtext | sí |  |
| colmap_detected | longtext | sí |  |
| bookings_leido | int(11) | sí |  |
| vuelos_in_window | int(11) | sí |  |
| transport_clientes | int(11) | sí |  |
| duration_ms | int(11) | sí |  |
| spreadsheet_id | varchar(54) | sí |  |
| tab_nombre | varchar(20) | sí |  |
| tabs_available | longtext | sí |  |
| header_row | int(11) | sí |  |
| lfd_fuera_de_ventana | int(11) | sí |  |
| frozen_rows | longtext | sí |  |
| sample_writes | longtext | sí |  |
| peso_filas_sin_dato | int(11) | sí |  |
| peso_consultas | int(11) | sí |  |
| peso_resueltos | int(11) | sí |  |
| peso_muestra | longtext | sí |  |
| tipo_filas_sin_dato | int(11) | sí |  |
| tipo_consultas | int(11) | sí |  |
| tipo_resueltos | int(11) | sí |  |
| tipo_muestra | longtext | sí |  |
| skipped_retiro_externo | int(11) | sí |  |
| peso_modo | varchar(20) | sí |  |
| reasignadas | longtext | sí |  |
| errores | longtext | sí |  |
| vuelos_pendiente | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_transport_hoja_global</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cb_max_rows | int(11) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| prueba_corrida | tinyint(1) | sí |  |
| backfill_peso_habilitado | tinyint(1) | sí |  |
| backfill_peso_max | int(11) | sí |  |
| backfill_peso_modo | varchar(20) | sí |  |
| backfill_tipo_modo | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>integ_workspace_sincronizacion_corridas</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cuando | datetime(3) | sí |  |
| prueba_corrida | tinyint(1) | sí |  |
| impersonando_id | bigint(20) unsigned | sí | MUL |
| revisadas | int(11) | sí |  |
| vivas | int(11) | sí |  |
| desactivadas | int(11) | sí |  |
| ya_desactivadas | int(11) | sí |  |
| admins_salteados | int(11) | sí |  |
| tope_alcanzado | tinyint(1) | sí |  |
| bajas | longtext | sí |  |
| errores | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>kpi_costos_cargos</strong> — 19 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| tipo | varchar(20) | sí |  |
| desde | date | sí |  |
| hasta | varchar(20) | sí |  |
| reparto | varchar(20) | sí |  |
| nota | varchar(21) | sí |  |
| estado | varchar(20) | sí |  |
| creado_por | varchar(64) | sí |  |
| creado_en | datetime(3) | sí |  |
| linea_id | bigint(20) unsigned | sí | MUL |
| linea_nombre | varchar(31) | sí |  |
| proveedor | varchar(28) | sí |  |
| monto_centavos | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>kpi_costos_dia</strong> — 52 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| dia | date | sí |  |
| kg_doc_af | double | sí |  |
| kg_doc_av | double | sí |  |
| kg_rec_af | double | sí |  |
| kg_rec_av | double | sí |  |
| kg_prod_af | double | sí |  |
| kg_prod_av | double | sí |  |
| costo_documental | int(11) | sí |  |
| costo_recepcion | int(11) | sí |  |
| costo_produccion | int(11) | sí |  |
| costo_screening | int(11) | sí |  |
| costo_indirecto | int(11) | sí |  |
| costo_otros | int(11) | sí |  |
| detalle_documental_horas_cent | int(11) | sí |  |
| detalle_documental_pallets_cent | int(11) | sí |  |
| detalle_documental_fijo_cent | int(11) | sí |  |
| detalle_documental_minutos | int(11) | sí |  |
| detalle_documental_personas | int(11) | sí |  |
| detalle_recepcion_horas_cent | int(11) | sí |  |
| detalle_recepcion_pallets_cent | int(11) | sí |  |
| detalle_recepcion_fijo_cent | int(11) | sí |  |
| detalle_recepcion_minutos | int(11) | sí |  |
| detalle_recepcion_personas | int(11) | sí |  |
| detalle_produccion_horas_cent | int(11) | sí |  |
| detalle_produccion_pallets_cent | int(11) | sí |  |
| detalle_produccion_fijo_cent | int(11) | sí |  |
| detalle_produccion_minutos | int(11) | sí |  |
| detalle_produccion_personas | int(11) | sí |  |
| detalle_screening_horas_cent | int(11) | sí |  |
| detalle_screening_pallets_cent | int(11) | sí |  |
| detalle_screening_fijo_cent | int(11) | sí |  |
| detalle_screening_minutos | int(11) | sí |  |
| detalle_screening_personas | int(11) | sí |  |
| detalle_indirecto_horas_cent | int(11) | sí |  |
| detalle_indirecto_pallets_cent | int(11) | sí |  |
| detalle_indirecto_fijo_cent | int(11) | sí |  |
| detalle_indirecto_minutos | int(11) | sí |  |
| detalle_indirecto_personas | int(11) | sí |  |
| screening_servicio | int(11) | sí |  |
| kg_estimado_doc_af | int(11) | sí |  |
| kg_estimado_rec_af | int(11) | sí |  |
| prod_excluido_af_importado_av | double | sí |  |
| prod_excluido_af_guias_en_av | double | sí |  |
| actualizado_en | datetime(3) | sí |  |
| screening_fuente | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>kpi_costos_dia_manual</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| cargo_id | bigint(20) unsigned | sí | MUL |
| linea_id | bigint(20) unsigned | sí | MUL |
| linea | varchar(31) | sí |  |
| grupo | varchar(20) | sí |  |
| centavos | int(11) | sí |  |
| ajuste | tinyint(1) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>kpi_costos_lineas</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(44) | sí |  |
| grupo | varchar(20) | sí |  |
| reparto | varchar(23) | sí |  |
| activa | tinyint(1) | sí |  |
| cuenta_contable | varchar(44) | sí |  |
| creado_en | datetime(3) | sí |  |
| tipo | varchar(27) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>kpi_costos_pedidos</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| por | varchar(34) | sí |  |
| creado_en | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| resultado_actualizado_en | datetime(3) | sí |  |
| resultado_desde | date | sí |  |
| resultado_hasta | date | sí |  |
| resultado_dias | int(11) | sí |  |
| resultado_por | varchar(34) | sí |  |
| resultado_segundos | int(11) | sí |  |
| resultado_hechos_reconstruidos | int(11) | sí |  |
| desde | date | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>kpi_guias</strong> — 29 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| fila_id | bigint(20) unsigned | sí | MUL |
| booking_id | bigint(20) unsigned | sí | MUL |
| booking_tipo | varchar(20) | sí |  |
| awb_numero | varchar(22) | sí |  |
| cliente_nombre | varchar(32) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| aerolinea | varchar(95) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_numero | varchar(37) | sí |  |
| destino | varchar(20) | sí |  |
| tipo_vuelo | varchar(20) | sí |  |
| kilos | double | sí |  |
| ingreso_doc | datetime(3) | sí |  |
| ingreso_fisico | datetime(3) | sí |  |
| armado_up_inicio | datetime(3) | sí |  |
| salida_bodega | datetime(3) | sí |  |
| llegada_destino | datetime(3) | sí |  |
| transport_empresa | varchar(28) | sí |  |
| dwell_hrs | double | sí |  |
| transport_hrs | double | sí |  |
| franja | varchar(20) | sí |  |
| h | varchar(26) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>kpi_hechos_recepcion</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| gross_por_dia | longtext | sí |  |
| piezas_por_dia | longtext | sí |  |
| piezas_total | int(11) | sí |  |
| dias | longtext | sí |  |
| reconstruido_en | datetime(3) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>kpi_meta</strong> — 20 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| por | varchar(20) | sí |  |
| borrados | int(11) | sí |  |
| posiciones | int(11) | sí |  |
| segundos | int(11) | sí |  |
| modo | varchar(20) | sí |  |
| alcance | varchar(45) | sí |  |
| guias | int(11) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| escritos | int(11) | sí |  |
| hasta | date | sí |  |
| desde | date | sí |  |
| dias | int(11) | sí |  |
| hechos_reconstruidos | varchar(190) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>kpi_metas</strong> — 19 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(27) | sí |  |
| aerolinea | varchar(20) | sí |  |
| metas_pag_md | int(11) | sí |  |
| metas_pmc_ld | int(11) | sí |  |
| metas_fqa_ld | int(11) | sí |  |
| metas_pla_ld | int(11) | sí |  |
| metas_dqf_ld | int(11) | sí |  |
| metas_ake_ld | int(11) | sí |  |
| metas_pag_ld | int(11) | sí |  |
| metas_pmc_md | int(11) | sí |  |
| metas_pqa_ld | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>kpi_pedidos</strong> — 20 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| completo | tinyint(1) | sí |  |
| por | varchar(44) | sí |  |
| creado_en | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| resultado_actualizado_en | datetime(3) | sí |  |
| resultado_modo | varchar(20) | sí |  |
| resultado_alcance | varchar(45) | sí |  |
| resultado_por | varchar(44) | sí |  |
| resultado_posiciones | int(11) | sí |  |
| resultado_guias | int(11) | sí |  |
| resultado_escritos | int(11) | sí |  |
| resultado_borrados | int(11) | sí |  |
| resultado_segundos | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_agente_estado</strong> — 20 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| inconsistency_cantidad | int(11) | sí |  |
| ultimo_estado | varchar(20) | sí |  |
| orphan_cantidad | int(11) | sí |  |
| checks_summary_critical | int(11) | sí |  |
| checks_summary_aviso | int(11) | sí |  |
| checks_summary_ok | int(11) | sí |  |
| mismatch_cantidad | int(11) | sí |  |
| actualizado_en_ts | datetime(3) | sí |  |
| ultimo_corrida | datetime(3) | sí |  |
| baselines | longtext | sí |  |
| completado_tasks | longtext | sí |  |
| f6_completado_en | datetime(3) | sí |  |
| ultimo_task | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_almacen_reassign_bitacora</strong> — 17 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| doc_recepciones_moved | int(11) | sí |  |
| ulds_moved | int(11) | sí |  |
| piezas_unassigned | int(11) | sí |  |
| bookings | int(11) | sí |  |
| booking_ids | longtext | sí |  |
| new_vuelo_id | bigint(20) unsigned | sí | MUL |
| new_vuelo_id_origen | varchar(80) | sí |  |
| called_por | varchar(33) | sí |  |
| is_mcl | tinyint(1) | sí |  |
| creado_en_ts | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_crosscheck_informes</strong> — 20 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(22) | sí |  |
| mes | varchar(20) | sí |  |
| corrida_en | datetime(3) | sí |  |
| total_in_hoja | int(11) | sí |  |
| total_excluded_etd | int(11) | sí |  |
| total_analyzed | int(11) | sí |  |
| total_invoiced | int(11) | sí |  |
| total_facturacion_no_factura | int(11) | sí |  |
| total_no_facturacion | int(11) | sí |  |
| total_vuelo_mismatch | int(11) | sí |  |
| total_awb_mismatch | int(11) | sí |  |
| awb_mismatches | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_crosscheck_informes_facturacion_no_factura</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| vuelo | varchar(20) | sí |  |
| awb1st | varchar(22) | sí |  |
| awb2nd | varchar(22) | sí |  |
| uld | varchar(20) | sí |  |
| pcs | int(11) | sí |  |
| cw | double | sí |  |
| pickupfrom | varchar(20) | sí |  |
| deliverto | varchar(42) | sí |  |
| dest | varchar(20) | sí |  |
| etd | varchar(190) | sí |  |
| cutoff | varchar(190) | sí |  |
| onhanddate | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_crosscheck_informes_no_facturacion</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| vuelo | varchar(23) | sí |  |
| awb1st | varchar(25) | sí |  |
| awb2nd | varchar(22) | sí |  |
| uld | varchar(20) | sí |  |
| pcs | int(11) | sí |  |
| cw | int(11) | sí |  |
| pickupfrom | varchar(20) | sí |  |
| deliverto | varchar(20) | sí |  |
| dest | varchar(20) | sí |  |
| etd | varchar(190) | sí |  |
| cutoff | varchar(190) | sí |  |
| onhanddate | varchar(28) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_crosscheck_informes_vuelo_mismatches</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| awb1st | varchar(22) | sí |  |
| awb2nd | varchar(22) | sí |  |
| sheetflight | varchar(20) | sí |  |
| invoiceflight | varchar(21) | sí |  |
| invoiceid_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_deletion_bitacora</strong> — 34 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| collection | varchar(36) | sí |  |
| documento_id | varchar(30) | sí |  |
| data | longtext | sí |  |
| borrado_en_ts | datetime(3) | sí |  |
| tipo | varchar(35) | sí |  |
| uid | varchar(38) | sí |  |
| correo | varchar(47) | sí |  |
| proveedores | varchar(58) | sí |  |
| ultimo_login | varchar(39) | sí |  |
| usuario_roles | longtext | sí |  |
| motivo | varchar(175) | sí |  |
| por_id | bigint(20) unsigned | sí | MUL |
| cuando | datetime(3) | sí |  |
| coleccion | varchar(28) | sí |  |
| cantidad | int(11) | sí |  |
| monto_total | decimal(18,4) | sí |  |
| called_por | varchar(45) | sí |  |
| is_mcl | tinyint(1) | sí |  |
| creado_en | longtext | sí |  |
| booking_id | bigint(20) unsigned | sí | MUL |
| booking_id_origen | varchar(80) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| guias | longtext | sí |  |
| booking | longtext | sí |  |
| doc_id | varchar(30) | sí |  |
| instantanea | longtext | sí |  |
| piezas_cargadas | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_deletion_bitacora_cargos</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| origen_id | varchar(30) | sí |  |
| so_numero | varchar(24) | sí |  |
| so_id | bigint(20) unsigned | sí | MUL |
| so_id_origen | varchar(80) | sí |  |
| cliente_nombre | varchar(27) | sí |  |
| descripcion | varchar(100) | sí |  |
| monto | decimal(18,4) | sí |  |
| estado | varchar(21) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_deletion_bitacora_no_tocados_por_est_qm8zam</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| id_id | bigint(20) unsigned | sí | MUL |
| factura_numero | varchar(21) | sí |  |
| monto | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_metricas_diario</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| agente_id | varchar(20) | sí |  |
| fecha | date | sí |  |
| metricas | longtext | sí |  |
| summary | text | sí |  |
| creado_en_ts | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_metricas_diario_metricas</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| nombre | varchar(41) | sí |  |
| value | varchar(190) | sí |  |
| estado | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_respaldo_documentos</strong> — 20 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| motivo | text | sí |  |
| booking_id | bigint(20) unsigned | sí | MUL |
| booking_id_origen | varchar(80) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| vuelo_numero | varchar(20) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(27) | sí |  |
| tomado_en | datetime(3) | sí |  |
| tomado_por_id | bigint(20) unsigned | sí | MUL |
| documentos_restaurados | int(11) | sí |  |
| restaurado | tinyint(1) | sí |  |
| restaurado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_respaldo_documentos_destinos</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| booking | varchar(30) | sí |  |
| mawb | varchar(22) | sí |  |
| guia | varchar(22) | sí |  |
| docs | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_respaldo_documentos_guias</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| awb_numero | varchar(22) | sí |  |
| awb_2nd_leg | varchar(22) | sí |  |
| mawb | varchar(22) | sí |  |
| documentos | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_respaldo_express_linea</strong> — 25 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| awb_1st_leg | varchar(20) | sí |  |
| awb_2nd_leg | varchar(20) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| vuelo_numero | varchar(34) | sí |  |
| estado | varchar(20) | sí |  |
| documentos_doc_ccsf_archivos | longtext | sí |  |
| screening_estado | varchar(20) | sí |  |
| screening_piezas_total | int(11) | sí |  |
| onhand_fecha | varchar(190) | sí |  |
| dropped_off_fecha_hora | varchar(190) | sí |  |
| import_1f_archivos | varchar(190) | sí |  |
| import_release_archivos | varchar(190) | sí |  |
| import_pago_archivos | varchar(190) | sí |  |
| comentarios_mcl | varchar(190) | sí |  |
| holds | varchar(190) | sí |  |
| backed_up_en | datetime(3) | sí |  |
| screening_events | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_uld_returns_correccion_bitacora</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| motivo | text | sí |  |
| comprobantes | int(11) | sí |  |
| ulds_agregados | int(11) | sí |  |
| sin_rastro | int(11) | sí |  |
| called_por_id | bigint(20) unsigned | sí | MUL |
| is_mcl | tinyint(1) | sí |  |
| creado_en_ts | datetime(3) | sí |  |
| quedan_en_verde | int(11) | sí |  |
| quedan_en_ambar | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_uld_returns_correccion_bitacora_detalle</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| id_id | bigint(20) unsigned | sí | MUL |
| archivo | varchar(57) | sí |  |
| agregados | longtext | sí |  |
| declarado | int(11) | sí |  |
| guardados | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_uld_returns_correccion_bitacora_fren_1nmhwl</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| id_id | bigint(20) unsigned | sí | MUL |
| archivo | varchar(54) | sí |  |
| tenia | int(11) | sí |  |
| quedaria | int(11) | sí |  |
| declarado | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_uld_returns_subido_en_bitacora</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| motivo | text | sí |  |
| comprobantes_rellenados | int(11) | sí |  |
| ya_tenian | int(11) | sí |  |
| sin_create_hora | int(11) | sí |  |
| returned_en_intacto | tinyint(1) | sí |  |
| called_por_id | bigint(20) unsigned | sí | MUL |
| is_mcl | tinyint(1) | sí |  |
| creado_en_ts | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>mant_uld_returns_subido_en_bitacora_fecha_11ca6p</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| id_id | bigint(20) unsigned | sí | MUL |
| papel | date | sí |  |
| subida | datetime(3) | sí |  |
| ulds | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>otros_sub_lineas</strong> — 21 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| linea_orden | int(11) | sí |  |
| embalaje_tipo | varchar(20) | sí |  |
| has_baterias_litio | tinyint(1) | sí |  |
| is_mercancia_peligrosa | tinyint(1) | sí |  |
| cantidad | int(11) | sí |  |
| largo_cm | double | sí |  |
| ancho_cm | double | sí |  |
| alto_cm | double | sí |  |
| cbm | double | sí |  |
| peso_kg | double | sí |  |
| location | varchar(20) | sí |  |
| remarks | varchar(66) | sí |  |
| foto_urls | longtext | sí |  |
| po_ref | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>otros_sub_sku_lineas</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| vin | varchar(27) | sí |  |
| sku | varchar(25) | sí |  |
| foto_urls | longtext | sí |  |
| case_pack | int(11) | sí |  |
| recibido_cantidad | int(11) | sí |  |
| unidades | int(11) | sí |  |
| cajas | int(11) | sí |  |
| embalaje_diff | int(11) | sí |  |
| embalaje_cantidad | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_acciones</strong> — 33 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| accion | varchar(25) | sí |  |
| nombre | varchar(26) | sí |  |
| puesto | varchar(25) | sí |  |
| posicion_id | varchar(25) | sí |  |
| jefe_id | bigint(20) unsigned | sí | MUL |
| esquema | varchar(20) | sí |  |
| feriados | tinyint(1) | sí |  |
| tarifa_centavos | varchar(190) | sí |  |
| salario_centavos | varchar(190) | sí |  |
| por_uid_id | bigint(20) unsigned | sí | MUL |
| por_nombre | varchar(22) | sí |  |
| creado_en | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| resultado_emp_id | varchar(30) | sí |  |
| resultado_aparato_id | varchar(30) | sí |  |
| mensaje | varchar(99) | sí |  |
| procesado_en | datetime(3) | sí |  |
| vencido | tinyint(1) | sí |  |
| pin_nuevo | varchar(190) | sí |  |
| tipo | varchar(20) | sí |  |
| dueno_emp_id | varchar(190) | sí |  |
| emp_id | varchar(30) | sí |  |
| fichaje_id | bigint(20) unsigned | sí | MUL |
| motivo | varchar(77) | sí |  |
| pallet_id | bigint(20) unsigned | sí | MUL |
| uld_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_aparatos</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(53) | sí |  |
| tipo | varchar(20) | sí |  |
| dueno_emp_id | varchar(30) | sí |  |
| activo | tinyint(1) | sí |  |
| bloqueado_en | datetime(3) | sí |  |
| bloqueado_motivo | varchar(43) | sí |  |
| enrolado_en | datetime(3) | sí |  |
| enrolado_por | varchar(30) | sí |  |
| ultimo_uso | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_bitacora</strong> — 51 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| que | varchar(35) | sí |  |
| fichaje_id | bigint(20) unsigned | sí | MUL |
| emp_id | varchar(30) | sí |  |
| nombre | varchar(47) | sí |  |
| antes | longtext | sí |  |
| motivo | varchar(167) | sí |  |
| por | varchar(54) | sí |  |
| por_uid | varchar(38) | sí |  |
| cuando | datetime(3) | sí |  |
| uld_id | bigint(20) unsigned | sí | MUL |
| pallet_id | bigint(20) unsigned | sí | MUL |
| reuso_de_id | bigint(20) unsigned | sí | MUL |
| reuso_de_dia | date | sí |  |
| reuso_de_nombre | varchar(41) | sí |  |
| reuso_de_companero_nombre | varchar(41) | sí |  |
| companero_id | varchar(30) | sí |  |
| companero_mcl | tinyint(1) | sí |  |
| tipo | varchar(20) | sí |  |
| tamano | varchar(20) | sí |  |
| via | varchar(20) | sí |  |
| estado | varchar(20) | sí |  |
| distancia_m | int(11) | sí |  |
| despues | longtext | sí |  |
| rojo | varchar(98) | sí |  |
| aparato_id | varchar(30) | sí |  |
| dueno_emp_id | varchar(30) | sí |  |
| esquema | varchar(20) | sí |  |
| companero_nombre | varchar(25) | sí |  |
| semana | date | sí |  |
| personas | int(11) | sí |  |
| intento | int(11) | sí |  |
| pendiente_id | bigint(20) unsigned | sí | MUL |
| aparatos_borrados | int(11) | sí |  |
| dia | date | sí |  |
| ajustes | int(11) | sí |  |
| quincena | date | sí |  |
| ip_bodega | varchar(20) | sí |  |
| ip_bodega_activa | tinyint(1) | sí |  |
| fichajes_movidos | int(11) | sí |  |
| ven_todos | longtext | sí |  |
| archivo | varchar(32) | sí |  |
| pallets | int(11) | sí |  |
| desde | date | sí |  |
| hasta | date | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_config</strong> — 28 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| margen_max_m | int(11) | sí |  |
| corte_semana | int(11) | sí |  |
| modo_login | varchar(20) | sí |  |
| ip_bodega | varchar(20) | sí |  |
| ven_todos | longtext | sí |  |
| geocerca_latitud | double | sí |  |
| geocerca_longitud | double | sí |  |
| geocerca_radio_m | int(11) | sí |  |
| redes_bodega | longtext | sí |  |
| ip_bodega_activa | tinyint(1) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| origen_actualizado_por_id | bigint(20) unsigned | sí | MUL |
| dias_reuso_uld | int(11) | sí |  |
| montos_bu_peque_o | int(11) | sí |  |
| montos_bu_regular | int(11) | sí |  |
| montos_bu_grande | int(11) | sí |  |
| montos_bd_64 | int(11) | sí |  |
| montos_bd_118 | int(11) | sí |  |
| montos_pap_peque_o | int(11) | sí |  |
| montos_pap_regular | int(11) | sí |  |
| montos_pap_grande | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_config_categorias</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| tipo | varchar(20) | sí |  |
| tamano | varchar(20) | sí |  |
| uld | varchar(49) | sí |  |
| activa | tinyint(1) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_config_posiciones</strong> — 8 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| nombre | varchar(34) | sí |  |
| origen_id | varchar(34) | sí |  |
| activa | tinyint(1) | sí |  |
| grupo | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_config_tipos</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| origen_id | varchar(20) | sí |  |
| nombre | varchar(25) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_fichajes</strong> — 27 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| emp_id | varchar(30) | sí |  |
| nombre | varchar(41) | sí |  |
| jefe_id | bigint(20) unsigned | sí | MUL |
| tipo | varchar(20) | sí |  |
| dia | date | sí |  |
| server_en | datetime(3) | sí |  |
| cliente_en | datetime(3) | sí |  |
| via | varchar(20) | sí |  |
| aparato_id | bigint(20) unsigned | sí | MUL |
| latitud | double | sí |  |
| longitud | double | sí |  |
| precision_m | int(11) | sí |  |
| distancia_m | int(11) | sí |  |
| dentro | tinyint(1) | sí |  |
| estado | varchar(20) | sí |  |
| motivo_revisar | varchar(77) | sí |  |
| foto_path | varchar(60) | sí |  |
| creado_en | datetime(3) | sí |  |
| declarada | tinyint(1) | sí |  |
| pendiente_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_fichajes_correcciones</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| que | varchar(20) | sí |  |
| antes | varchar(190) | sí |  |
| despues | varchar(190) | sí |  |
| motivo | varchar(77) | sí |  |
| por_uid_id | bigint(20) unsigned | sí | MUL |
| por_nombre | varchar(24) | sí |  |
| cuando | datetime(3) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_intentos</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| desde | bigint(20) | sí |  |
| fallos | int(11) | sí |  |
| desde_hora | bigint(20) | sí |  |
| fallos_hora | int(11) | sí |  |
| ultimo | bigint(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_pallets</strong> — 30 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| uld_id | bigint(20) unsigned | sí | MUL |
| reuso_de_id | bigint(20) unsigned | sí | MUL |
| reuso_de_dia | date | sí |  |
| reuso_de_nombre | varchar(41) | sí |  |
| reuso_de_companero_nombre | varchar(41) | sí |  |
| emp_id | varchar(30) | sí |  |
| nombre | varchar(41) | sí |  |
| jefe_id | bigint(20) unsigned | sí | MUL |
| companero_id | varchar(30) | sí |  |
| companero_nombre | varchar(41) | sí |  |
| companero_mcl | tinyint(1) | sí |  |
| participantes | longtext | sí |  |
| tipo | varchar(20) | sí |  |
| tamano | varchar(20) | sí |  |
| solo_de | varchar(30) | sí |  |
| dia | date | sí |  |
| fotos | longtext | sí |  |
| cargado_por | varchar(20) | sí |  |
| estado | varchar(20) | sí |  |
| creado_en | datetime(3) | sí |  |
| validacion | longtext | sí |  |
| solo_rechazado | varchar(190) | sí |  |
| foto_path | varchar(60) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_pallets_correcciones</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| que | varchar(23) | sí |  |
| antes | varchar(98) | sí |  |
| despues | varchar(35) | sí |  |
| motivo | varchar(117) | sí |  |
| por_uid_id | bigint(20) unsigned | sí | MUL |
| por_nombre | varchar(22) | sí |  |
| cuando | datetime(3) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_pallet_valor</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| uld_id | bigint(20) unsigned | sí | MUL |
| centavos | int(11) | sí |  |
| dia | date | sí |  |
| jefe_id | bigint(20) unsigned | sí | MUL |
| emp_id | varchar(30) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_pendientes</strong> — 25 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| emp_id | varchar(30) | sí |  |
| nombre | varchar(40) | sí |  |
| jefe_id | bigint(20) unsigned | sí | MUL |
| dia | date | sí |  |
| entrada_id | bigint(20) unsigned | sí | MUL |
| entrada_en | datetime(3) | sí |  |
| salida_id | bigint(20) unsigned | sí | MUL |
| salida_declarada | datetime(3) | sí |  |
| creado_en | datetime(3) | sí |  |
| vence_en | datetime(3) | sí |  |
| avisos_nuevo | datetime(3) | sí |  |
| avisos_recordatorio | datetime(3) | sí |  |
| avisos_vencido | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| resuelto_por | varchar(22) | sí |  |
| resuelto_por_uid_id | bigint(20) unsigned | sí | MUL |
| resuelto_en | datetime(3) | sí |  |
| motivo | varchar(33) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_productividad_semanas</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| lunes | date | sí |  |
| inicio | date | sí |  |
| fin | date | sí |  |
| total_cent | int(11) | sí |  |
| liquidada_por | varchar(25) | sí |  |
| liquidada_por_uid_id | bigint(20) unsigned | sí | MUL |
| liquidada_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_productividad_semanas_emisiones</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| por | varchar(25) | sí |  |
| por_uid_id | bigint(20) unsigned | sí | MUL |
| en | datetime(3) | sí |  |
| total_cent | int(11) | sí |  |
| personas | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_productividad_semanas_filas</strong> — 17 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| emp_id | varchar(30) | sí |  |
| nombre | varchar(41) | sí |  |
| pallets | int(11) | sí |  |
| porcategoria_bu_regular | int(11) | sí |  |
| porcategoria_bd_64 | int(11) | sí |  |
| porcategoria_bu_peque_o | int(11) | sí |  |
| porcategoria_pap_regular | int(11) | sí |  |
| porcategoria_bd_118 | int(11) | sí |  |
| porcategoria_pap_peque_o | int(11) | sí |  |
| porsemana | longtext | sí |  |
| cent_pallets | int(11) | sí |  |
| cent_ajustes | int(11) | sí |  |
| cent_total | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_quincenas</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| inicio | date | sí |  |
| fin | date | sí |  |
| semanas | longtext | sí |  |
| semana_pago | date | sí |  |
| total_cent | int(11) | sí |  |
| liquidada_por | varchar(22) | sí |  |
| liquidada_por_uid_id | bigint(20) unsigned | sí | MUL |
| liquidada_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_quincenas_emisiones</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| por | varchar(22) | sí |  |
| por_uid_id | bigint(20) unsigned | sí | MUL |
| en | datetime(3) | sí |  |
| total_cent | int(11) | sí |  |
| personas | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>personal_quincenas_filas</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| emp_id | varchar(30) | sí |  |
| nombre | varchar(41) | sí |  |
| pallets | int(11) | sí |  |
| porcategoria_bu_grande | int(11) | sí |  |
| porcategoria_bd_118 | int(11) | sí |  |
| porcategoria_bu_regular | int(11) | sí |  |
| porcategoria_bu_peque_o | int(11) | sí |  |
| porcategoria_bd_64 | int(11) | sí |  |
| porsemana | longtext | sí |  |
| cent_pallets | int(11) | sí |  |
| cent_ajustes | int(11) | sí |  |
| cent_total | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_ajustes</strong> — 28 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| ultimo_corrida_estado | varchar(20) | sí |  |
| switched_real_por | varchar(54) | sí |  |
| prueba_corrida | tinyint(1) | sí |  |
| switched_real_en | datetime(3) | sí |  |
| habilitado | tinyint(1) | sí |  |
| ultimo_corrida_prueba | tinyint(1) | sí |  |
| mail_habilitado | tinyint(1) | sí |  |
| mail_hasta | longtext | sí |  |
| mail_cc | longtext | sí |  |
| ultimo_corrida_cantidad | int(11) | sí |  |
| lock_corrida_id | bigint(20) unsigned | sí | MUL |
| ultimo_attempt_en | datetime(3) | sí |  |
| ultimo_corrida | datetime(3) | sí |  |
| ultimo_corrida_id | bigint(20) unsigned | sí | MUL |
| lock_until | varchar(190) | sí |  |
| gmail_cuenta | varchar(36) | sí |  |
| ultimo_error | varchar(23) | sí |  |
| ultimo_error_en | datetime(3) | sí |  |
| disabled_en | datetime(3) | sí |  |
| disabled_por | varchar(57) | sí |  |
| disabled_motivo | varchar(153) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_ajustes_screening_settings</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| gmail_cuenta | varchar(38) | sí |  |
| phantom_k9_correos | longtext | sí |  |
| habilitado | tinyint(1) | sí |  |
| mcl_alerta_correos | longtext | sí |  |
| ultimo_corrida_estado | varchar(20) | sí |  |
| ultimo_corrida_retried | int(11) | sí |  |
| ultimo_search_found | int(11) | sí |  |
| ultimo_corrida_diag | longtext | sí |  |
| ultimo_corrida_cantidad | int(11) | sí |  |
| gmail_messages_total | int(11) | sí |  |
| ultimo_corrida | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_alertas</strong> — 34 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| alerta_tipo | varchar(28) | sí |  |
| category | varchar(20) | sí |  |
| raw_linea | varchar(50) | sí |  |
| awb_leido | varchar(22) | sí |  |
| awb_digits | varchar(22) | sí |  |
| left_digits | varchar(22) | sí |  |
| uld | varchar(20) | sí |  |
| piezas_screeneadas | int(11) | sí |  |
| suggestion | longtext | sí |  |
| screeneadas_en | datetime(3) | sí |  |
| handler | varchar(33) | sí |  |
| gmail_mensaje_id | bigint(20) unsigned | sí | MUL |
| gmail_thread_id | bigint(20) unsigned | sí | MUL |
| gmail_rfc_mensaje_id | varchar(57) | sí |  |
| gmail_asunto | varchar(63) | sí |  |
| gmail_interno_fecha | bigint(20) | sí |  |
| certificado_pdf_url | text | sí |  |
| screening_id | bigint(20) unsigned | sí | MUL |
| estado | varchar(20) | sí |  |
| resolved | tinyint(1) | sí |  |
| creado_en | datetime(3) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| mail_estado | varchar(24) | sí |  |
| certificado_pdfs_backfilled_en | datetime(3) | sí |  |
| resolved_en | datetime(3) | sí |  |
| resolution | varchar(20) | sí |  |
| mail | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_alertas_certificado_pdfs</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| url | text | sí |  |
| nombre_archivo | varchar(36) | sí |  |
| clase | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_alertas_options</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| awb_numero | varchar(22) | sí |  |
| awb_digits | varchar(21) | sí |  |
| piezas | int(11) | sí |  |
| piezas_match | tinyint(1) | sí |  |
| vuelos | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_awb_screenings</strong> — 44 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| gmail_mensaje_id | bigint(20) unsigned | sí | MUL |
| gmail_asunto | varchar(105) | sí |  |
| gmail_interno_fecha | bigint(20) | sí |  |
| linea_index | int(11) | sí |  |
| raw_linea | varchar(50) | sí |  |
| format | varchar(21) | sí |  |
| awb_numero | varchar(22) | sí |  |
| awb_digits | varchar(22) | sí |  |
| left_digits | varchar(22) | sí |  |
| piezas_screeneadas | int(11) | sí |  |
| piezas_total | int(11) | sí |  |
| uld | varchar(20) | sí |  |
| uld_total | int(11) | sí |  |
| screeneadas_en | datetime(3) | sí |  |
| screeneadas_en_tz | varchar(26) | sí |  |
| handler | varchar(33) | sí |  |
| mcl_representante | varchar(26) | sí |  |
| certificado_pdf_url | text | sí |  |
| corrida_id | bigint(20) unsigned | sí | MUL |
| processed_en | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| awb_doc_ids | longtext | sí |  |
| vuelo_ids | longtext | sí |  |
| duplicate_of_id | bigint(20) unsigned | sí | MUL |
| applied_desde_pendiente_en | datetime(3) | sí |  |
| alerta_id | bigint(20) unsigned | sí | MUL |
| alerta_tipo | varchar(28) | sí |  |
| certificado_pdfs_backfilled_en | datetime(3) | sí |  |
| applied_en | datetime(3) | sí |  |
| method | varchar(20) | sí |  |
| nota | varchar(63) | sí |  |
| certificado_nombre_archivo | varchar(186) | sí |  |
| manual_entry_id | bigint(20) unsigned | sí | MUL |
| creado_por | varchar(44) | sí |  |
| fuente | varchar(23) | sí |  |
| upload_id | bigint(20) unsigned | sí | MUL |
| subido_por_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_awb_screenings_certificado_pdfs</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| url | text | sí |  |
| nombre_archivo | varchar(36) | sí |  |
| clase | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_awb_screening_corridas</strong> — 31 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| corrida_id | bigint(20) unsigned | sí | MUL |
| fuente | varchar(20) | sí |  |
| triggered_por | varchar(44) | sí |  |
| prueba_corrida | tinyint(1) | sí |  |
| started_en | datetime(3) | sí |  |
| correos_found | int(11) | sí |  |
| correos_new | int(11) | sí |  |
| lineas | int(11) | sí |  |
| applied | int(11) | sí |  |
| duplicates | int(11) | sí |  |
| uld_pendiente | int(11) | sí |  |
| unreadable | int(11) | sí |  |
| alertas_typo | int(11) | sí |  |
| alertas_not_found | int(11) | sí |  |
| alertas_resolved | int(11) | sí |  |
| mails_enviado | int(11) | sí |  |
| mails_held | int(11) | sí |  |
| awbs_actualizado | int(11) | sí |  |
| errores | longtext | sí |  |
| query | varchar(68) | sí |  |
| estado | varchar(20) | sí |  |
| finished_en | datetime(3) | sí |  |
| awbs_resynced | int(11) | sí |  |
| awbs_resynced_list | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_awb_screening_corridas_details</strong> — 21 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| id_id | bigint(20) unsigned | sí | MUL |
| raw | varchar(50) | sí |  |
| screeneadas_en | datetime(3) | sí |  |
| resultado | varchar(24) | sí |  |
| awb | varchar(23) | sí |  |
| piezas | int(11) | sí |  |
| vuelos | longtext | sí |  |
| uld | varchar(20) | sí |  |
| alerta_tipo | varchar(28) | sí |  |
| suggestion | varchar(22) | sí |  |
| duplicate_of_id | bigint(20) unsigned | sí | MUL |
| vuelo | varchar(40) | sí |  |
| estado | varchar(20) | sí |  |
| pcs | varchar(20) | sí |  |
| certificados | int(11) | sí |  |
| rule | varchar(20) | sí |  |
| resolution | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_awb_screening_disparadores</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| creado_por | varchar(44) | sí |  |
| creado_en | datetime(3) | sí |  |
| started_en | datetime(3) | sí |  |
| resultado | longtext | sí |  |
| finished_en | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| nota | varchar(51) | sí |  |
| backfill_pdfs | tinyint(1) | sí |  |
| prueba_corrida | tinyint(1) | sí |  |
| dias | int(11) | sí |  |
| desde_inicio | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_awb_screening_docs</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| awb_numero | varchar(22) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_awb_screening_docs_archivos</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| origen_id | varchar(30) | sí |  |
| nombre | varchar(62) | sí |  |
| url | text | sí |  |
| path | varchar(118) | sí |  |
| content_tipo | varchar(25) | sí |  |
| tamano | int(11) | sí |  |
| subido_por | varchar(44) | sí |  |
| subido_en | datetime(3) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_awb_screening_manual</strong> — 21 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| awb_numero | varchar(22) | sí |  |
| piezas | int(11) | sí |  |
| nota | varchar(63) | sí |  |
| creado_por | varchar(44) | sí |  |
| creado_por_nombre | varchar(23) | sí |  |
| creado_en | datetime(3) | sí |  |
| clase | varchar(21) | sí |  |
| pdf_url | text | sí |  |
| pdf_path | text | sí |  |
| nombre_archivo | varchar(186) | sí |  |
| processed_en | datetime(3) | sí |  |
| error | varchar(47) | sí |  |
| estado | varchar(20) | sí |  |
| screening_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_awb_screening_uploads</strong> — 34 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| pdf_texto | text | sí |  |
| pdf_url | text | sí |  |
| pdf_path | varchar(106) | sí |  |
| nombre_archivo | varchar(66) | sí |  |
| desde_awb | varchar(22) | sí |  |
| creado_por | varchar(43) | sí |  |
| creado_por_nombre | varchar(23) | sí |  |
| creado_en | datetime(3) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| reject_mensaje | varchar(190) | sí |  |
| clase | varchar(20) | sí |  |
| reject_motivo | varchar(20) | sí |  |
| estado | varchar(20) | sí |  |
| test | tinyint(1) | sí |  |
| handler_full | varchar(65) | sí |  |
| mcl_representante | varchar(24) | sí |  |
| handler | varchar(33) | sí |  |
| counts_apply | int(11) | sí |  |
| counts_duplicate | int(11) | sí |  |
| counts_alerta | int(11) | sí |  |
| counts_unreadable | int(11) | sí |  |
| screeneadas_en | datetime(3) | sí |  |
| confirmed_por | varchar(43) | sí |  |
| confirmed_en | datetime(3) | sí |  |
| applied_en | datetime(3) | sí |  |
| alerta_cantidad | int(11) | sí |  |
| applied_cantidad | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_awb_screening_uploads_lineas</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| index | int(11) | sí |  |
| raw | varchar(46) | sí |  |
| format | varchar(20) | sí |  |
| awb | varchar(22) | sí |  |
| awb_digits | varchar(21) | sí |  |
| uld | varchar(190) | sí |  |
| piezas | int(11) | sí |  |
| outcome | varchar(20) | sí |  |
| duplicate_of_id | bigint(20) unsigned | sí | MUL |
| awb_doc_ids | longtext | sí |  |
| vuelo_ids | longtext | sí |  |
| vuelos | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_certificados</strong> — 34 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| gmail_mensaje_id | varchar(26) | sí |  |
| gmail_asunto | varchar(105) | sí |  |
| gmail_desde | varchar(58) | sí |  |
| gmail_fecha | varchar(41) | sí |  |
| screener_empresa | varchar(20) | sí |  |
| screener_nombre | varchar(33) | sí |  |
| screening_fecha | varchar(190) | sí |  |
| screening_hora | varchar(20) | sí |  |
| mcl_representante | varchar(26) | sí |  |
| tsa_entry | varchar(20) | sí |  |
| total_ulds | int(11) | sí |  |
| doc_url | text | sí |  |
| doc_nombre_archivo | varchar(60) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| estado | varchar(22) | sí |  |
| processed_en | datetime(3) | sí |  |
| creado_en | datetime(3) | sí |  |
| retried_en | datetime(3) | sí |  |
| matched_ulds | int(11) | sí |  |
| fuente | varchar(23) | sí |  |
| extracted_fecha | date | sí |  |
| extracted_hora | varchar(20) | sí |  |
| extracted_phantom_screener | varchar(33) | sí |  |
| extracted_mcl_representante | varchar(27) | sí |  |
| extracted_tsa_entry | varchar(26) | sí |  |
| extracted_uld_lineas | longtext | sí |  |
| rematched_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_certificados_uld_lineas</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| pallet_numero | varchar(24) | sí |  |
| awb | varchar(23) | sí |  |
| piezas | int(11) | sí |  |
| matched | tinyint(1) | sí |  |
| pallet_tag_id | bigint(20) unsigned | sí | MUL |
| pallet_tag_id_origen | varchar(80) | sí |  |
| original_pallet_numero | varchar(23) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_correos</strong> — 25 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| gmail_mensaje_id | bigint(20) unsigned | sí | MUL |
| gmail_thread_id | bigint(20) unsigned | sí | MUL |
| gmail_thread_id_origen | varchar(80) | sí |  |
| gmail_rfc_mensaje_id | varchar(90) | sí |  |
| gmail_asunto | varchar(105) | sí |  |
| gmail_desde | varchar(56) | sí |  |
| gmail_fecha | varchar(41) | sí |  |
| gmail_interno_fecha | bigint(20) | sí |  |
| screeneadas_en | datetime(3) | sí |  |
| handler | varchar(33) | sí |  |
| mcl_representante | varchar(26) | sí |  |
| format | varchar(20) | sí |  |
| linea_cantidad | int(11) | sí |  |
| certificado_pdf_url | text | sí |  |
| certificado_pdf_nombre_archivo | varchar(36) | sí |  |
| corrida_id | bigint(20) unsigned | sí | MUL |
| processed_en | datetime(3) | sí |  |
| certificado_pdfs_backfilled_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_correos_certificado_pdfs</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| url | text | sí |  |
| nombre_archivo | varchar(36) | sí |  |
| clase | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_disparadores</strong> — 24 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| fecha_modo | varchar(24) | sí |  |
| triggered_por | varchar(45) | sí |  |
| desde_fecha | date | sí |  |
| hasta_fecha | varchar(190) | sí |  |
| reprocess_failed | tinyint(1) | sí |  |
| triggered_en | datetime(3) | sí |  |
| started_en | datetime(3) | sí |  |
| resultado_estado | varchar(20) | sí |  |
| resultado_cantidad | int(11) | sí |  |
| resultado_reprocessed | int(11) | sí |  |
| resultado_flightsrecalculated | int(11) | sí |  |
| resultado_error | varchar(23) | sí |  |
| finished_en | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| creado_por | varchar(32) | sí |  |
| creado_en | datetime(3) | sí |  |
| error | varchar(23) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_dryrun</strong> — 17 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| since | datetime(3) | sí |  |
| creado | datetime(3) | sí |  |
| por | varchar(20) | sí |  |
| resultado_estado | varchar(20) | sí |  |
| resultado_cantidad | int(11) | sí |  |
| resultado_retriedunmatched | int(11) | sí |  |
| escrituras_total | int(11) | sí |  |
| terminado_en | datetime(3) | sí |  |
| error | varchar(190) | sí |  |
| estado | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_dryrun_diag</strong> — 12 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| msgid | varchar(26) | sí |  |
| outcome | varchar(27) | sí |  |
| asunto | varchar(62) | sí |  |
| bodylen | int(11) | sí |  |
| topmime | varchar(25) | sí |  |
| pdfpartsfound | int(11) | sí |  |
| parsedlines | int(11) | sí |  |
| groups | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_dryrun_escrituras</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| op | varchar(22) | sí |  |
| path | varchar(86) | sí |  |
| data | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_events</strong> — 27 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| gmail_mensaje_id | varchar(41) | sí |  |
| gmail_asunto | text | sí |  |
| gmail_fecha | varchar(190) | sí |  |
| pdf_url | text | sí |  |
| pdf_almacenaje_path | varchar(145) | sí |  |
| pdf_nombre_archivo | varchar(89) | sí |  |
| extracted | longtext | sí |  |
| match_method | varchar(27) | sí |  |
| matched_linea_awb | varchar(22) | sí |  |
| match_estado | varchar(20) | sí |  |
| error_motivo | varchar(47) | sí |  |
| processed_en | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| matched_booking_id | bigint(20) unsigned | sí | MUL |
| matched_booking_id_origen | varchar(80) | sí |  |
| matched_via | varchar(44) | sí |  |
| matched_vuelo_id | bigint(20) unsigned | sí | MUL |
| matched_vuelo_id_origen | varchar(80) | sí |  |
| near_match_suggestion | varchar(188) | sí |  |
| retried_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_config</strong> — 23 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| tarifa_regular | int(11) | sí |  |
| tarifa_adhoc | int(11) | sí |  |
| minimo_primer_bloque_h | int(11) | sí |  |
| tope_mcl_h | int(11) | sí |  |
| meta_kg | double | sí |  |
| av_desde | date | sí |  |
| av_hasta | date | sí |  |
| alerta_para | longtext | sí |  |
| phantom_para | longtext | sí |  |
| cc_operaciones | longtext | sí |  |
| accesos | longtext | sí |  |
| control_desde | date | sí |  |
| phantom_facturacion | longtext | sí |  |
| origen_actualizado_por_id | bigint(20) unsigned | sí | MUL |
| alerta_hora | varchar(20) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_config_historial_tarifas</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| en | datetime(3) | sí |  |
| por | varchar(23) | sí |  |
| desde | date | sí |  |
| adhoc | int(11) | sí |  |
| regular | int(11) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_config_preset</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| ini | varchar(20) | sí |  |
| fin | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_dias</strong> — 21 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| historico | tinyint(1) | sí |  |
| fuente | varchar(58) | sí |  |
| nota | text | sí |  |
| actualizado_por | varchar(44) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| envio_por | varchar(44) | sí |  |
| envio_en | datetime(3) | sí |  |
| envio_historico | tinyint(1) | sí |  |
| envio_tarde | tinyint(1) | sí |  |
| envio_aproximado | tinyint(1) | sí |  |
| envio_envio_id | bigint(20) unsigned | sí | MUL |
| envio_gmail_id | varchar(26) | sí |  |
| alerta_21 | longtext | sí |  |
| sin_plan_dia_anterior | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_dias_bloques</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| origen_id | varchar(20) | sí |  |
| ini | varchar(20) | sí |  |
| fin | varchar(20) | sí |  |
| tarifa | varchar(20) | sí |  |
| autoriza | varchar(23) | sí |  |
| motivo | text | sí |  |
| paga | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_dias_cambios_enviados</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| por | varchar(44) | sí |  |
| en | datetime(3) | sí |  |
| historico | tinyint(1) | sí |  |
| bloques | longtext | sí |  |
| envio_id | bigint(20) unsigned | sí | MUL |
| gmail_id | varchar(26) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_dias_correcciones</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| por | varchar(44) | sí |  |
| en | datetime(3) | sí |  |
| motivo | varchar(94) | sí |  |
| antes | varchar(47) | sí |  |
| ahora | varchar(34) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_dias_plan</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| ini | varchar(20) | sí |  |
| fin | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_dias_ultimo_enviado</strong> — 6 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| ini | varchar(20) | sí |  |
| fin | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_dias_ultimo_enviado_bloques</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| origen_id | varchar(20) | sí |  |
| ini | varchar(20) | sí |  |
| fin | varchar(20) | sí |  |
| tarifa | varchar(20) | sí |  |
| autoriza | varchar(23) | sí |  |
| motivo | text | sí |  |
| paga | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_envios</strong> — 20 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| dia | date | sí |  |
| por | varchar(44) | sí |  |
| por_nombre | varchar(23) | sí |  |
| creado_en | datetime(3) | sí |  |
| cc | longtext | sí |  |
| texto | text | sí |  |
| estado | varchar(20) | sí |  |
| tipo | varchar(20) | sí |  |
| para | longtext | sí |  |
| asunto | varchar(71) | sí |  |
| gmail_id | varchar(26) | sí |  |
| atendido_en | datetime(3) | sí |  |
| enviado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_facturas</strong> — 43 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| para | varchar(20) | sí |  |
| archivo_path | varchar(84) | sí |  |
| archivo_nombre | varchar(50) | sí |  |
| subida_por_id | bigint(20) unsigned | sí | MUL |
| subida_en | datetime(3) | sí |  |
| leyendo_desde | datetime(3) | sí |  |
| suma | double | sí |  |
| lineas_con_dudas | int(11) | sí |  |
| estado | varchar(20) | sí |  |
| numero | varchar(20) | sí |  |
| periodo_desde | date | sí |  |
| periodo_hasta | date | sí |  |
| meses | longtext | sí |  |
| duplicada_de_id | bigint(20) unsigned | sí | MUL |
| error | varchar(190) | sí |  |
| cliente | varchar(27) | sí |  |
| fecha | date | sí |  |
| dudas | longtext | sí |  |
| total | decimal(18,4) | sí |  |
| leida_en | datetime(3) | sí |  |
| ia_modelo | varchar(27) | sí |  |
| analizar_motivo | varchar(33) | sí |  |
| analizar_pedido | datetime(3) | sí |  |
| analisis | longtext | sí |  |
| tipo_doc | varchar(20) | sí |  |
| espera_correccion_por_id | bigint(20) unsigned | sí | MUL |
| espera_correccion_en | datetime(3) | sí |  |
| reclamo_antes | varchar(190) | sí |  |
| version | int(11) | sí |  |
| motivo_anulacion | varchar(66) | sí |  |
| revisada_por_id | bigint(20) unsigned | sí | MUL |
| revisada_en | datetime(3) | sí |  |
| reclamo | varchar(190) | sí |  |
| reemplazada_por | varchar(190) | sí |  |
| reemplaza_a | varchar(190) | sí |  |
| final | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>screening_k9_facturas_lineas</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| n | int(11) | sí |  |
| fecha | date | sí |  |
| producto | varchar(39) | sí |  |
| descripcion | varchar(123) | sí |  |
| tipo | varchar(20) | sí |  |
| cantidad | double | sí |  |
| tarifa | int(11) | sí |  |
| monto | decimal(18,4) | sí |  |
| franjas | longtext | sí |  |
| dudas | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_chofer_cola</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| chofer_nombre | varchar(32) | sí |  |
| proveedor_id | bigint(20) unsigned | sí | MUL |
| proveedor_nombre | varchar(27) | sí |  |
| patente | varchar(20) | sí |  |
| gps_latitud | double | sí |  |
| gps_longitud | double | sí |  |
| creado_en | datetime(3) | sí |  |
| vence_en | datetime(3) | sí |  |
| vinculado_do_id | bigint(20) unsigned | sí | MUL |
| vinculado_do_id_origen | varchar(80) | sí |  |
| estado | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_config</strong> — 10 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| activo | tinyint(1) | sí |  |
| inicio | date | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_entrega_ordenes</strong> — 31 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| do_numero | varchar(20) | sí |  |
| estado | varchar(20) | sí |  |
| creado_en | datetime(3) | sí |  |
| awb_claves | longtext | sí |  |
| custody_method | varchar(24) | sí |  |
| escort_nombre | text | sí |  |
| ulds_loaded | longtext | sí |  |
| ccsf_screening_tipo | varchar(20) | sí |  |
| accepted_for | varchar(20) | sí |  |
| origen | varchar(20) | sí |  |
| chofer_cola_id | bigint(20) unsigned | sí | MUL |
| chofer_cola_id_origen | varchar(80) | sí |  |
| creado_por | varchar(45) | sí |  |
| seguimiento_id | varchar(190) | sí |  |
| mcl_agente | varchar(45) | sí |  |
| seal_numero | varchar(21) | sí |  |
| chofer_nombre | varchar(32) | sí |  |
| trucking_empresa | varchar(28) | sí |  |
| fecha | datetime(3) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| chofer_pin | varchar(20) | sí |  |
| fuente | varchar(22) | sí |  |
| av_do_id | bigint(20) unsigned | sí | MUL |
| av_do_id_origen | varchar(80) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_entrega_ordenes_awb_entries</strong> — 23 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| peso | double | sí |  |
| booking_id | bigint(20) unsigned | sí | MUL |
| booking_tipo | varchar(20) | sí |  |
| awb_numero | varchar(22) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| has_bateria | tinyint(1) | sí |  |
| destino | varchar(22) | sí |  |
| vuelo_numero | varchar(25) | sí |  |
| awb_1st_leg | varchar(24) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| awb_index | int(11) | sí |  |
| aerolinea | varchar(95) | sí |  |
| piezas | int(11) | sí |  |
| frozen_pc | varchar(20) | sí |  |
| deliver_hasta | varchar(95) | sí |  |
| cliente_nombre | varchar(32) | sí |  |
| selected_hawb_indices | longtext | sí |  |
| agente_nombre | varchar(190) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_entrega_seguimiento</strong> — 36 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| aerolinea | varchar(95) | sí |  |
| proveedor_id | bigint(20) unsigned | sí | MUL |
| creado_en | datetime(3) | sí |  |
| do_id | bigint(20) unsigned | sí | MUL |
| do_id_origen | varchar(80) | sí |  |
| chofer_pin | varchar(20) | sí |  |
| chofer_nombre | varchar(32) | sí |  |
| do_numero | varchar(20) | sí |  |
| chofer_patente | varchar(190) | sí |  |
| proveedor_nombre | varchar(27) | sí |  |
| corrections | longtext | sí |  |
| chofer_cola_id | bigint(20) unsigned | sí | MUL |
| chofer_cola_id_origen | varchar(80) | sí |  |
| hitos_llegada_mcl_gps | longtext | sí |  |
| hitos_llegada_mcl_timestamp | datetime(3) | sí |  |
| hitos_camion_loaded_gps | longtext | sí |  |
| hitos_camion_loaded_timestamp | datetime(3) | sí |  |
| hitos_camion_loaded_seal_foto_url | text | sí |  |
| hitos_llegada_aerolinea_timestamp | datetime(3) | sí |  |
| hitos_llegada_aerolinea_gps | longtext | sí |  |
| hitos_gate_assigned_timestamp | datetime(3) | sí |  |
| hitos_gate_assigned_gps | longtext | sí |  |
| hitos_unload_inicio_timestamp | datetime(3) | sí |  |
| hitos_unload_inicio_gps | longtext | sí |  |
| hitos_unload_fin_timestamp | datetime(3) | sí |  |
| hitos_unload_fin_gps | longtext | sí |  |
| estado | varchar(21) | sí |  |
| fuente | varchar(22) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_facturas</strong> — 48 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| archivo_path | varchar(136) | sí |  |
| archivo_nombre | varchar(102) | sí |  |
| subida_por_id | bigint(20) unsigned | sí | MUL |
| subida_en | datetime(3) | sí |  |
| leyendo_desde | datetime(3) | sí |  |
| lineas_con_dudas | int(11) | sí |  |
| estado | varchar(20) | sí |  |
| numero | varchar(20) | sí |  |
| duplicada_de_id | bigint(20) unsigned | sí | MUL |
| error | varchar(190) | sí |  |
| suma_cent | int(11) | sí |  |
| total_cent | int(11) | sí |  |
| vence | date | sí |  |
| fecha | date | sí |  |
| leida_en | datetime(3) | sí |  |
| ia_modelo | varchar(27) | sí |  |
| proveedor | varchar(20) | sí |  |
| conciliar_pedido | varchar(190) | sí |  |
| conciliacion | longtext | sí |  |
| meses | longtext | sí |  |
| reparto | longtext | sí |  |
| tipo_doc | varchar(22) | sí |  |
| reclamo | longtext | sí |  |
| espera_correccion_por_id | bigint(20) unsigned | sí | MUL |
| espera_correccion_en | datetime(3) | sí |  |
| final | tinyint(1) | sí |  |
| reclamo_antes | varchar(190) | sí |  |
| revisada_por_id | bigint(20) unsigned | sí | MUL |
| revisada_en | datetime(3) | sí |  |
| fecha_corregida_antes_fecha | date | sí |  |
| fecha_corregida_antes_vence | date | sí |  |
| fecha_corregida_por_id | bigint(20) unsigned | sí | MUL |
| fecha_corregida_motivo | varchar(44) | sí |  |
| fecha_corregida_en | datetime(3) | sí |  |
| aplica_a | varchar(20) | sí |  |
| aplica_a_id | bigint(20) unsigned | sí | MUL |
| dudas | longtext | sí |  |
| motivo_anulacion | varchar(89) | sí |  |
| reemplaza_a_id | bigint(20) unsigned | sí | MUL |
| version | int(11) | sí |  |
| reemplazada_por_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_facturas_lineas</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| n | int(11) | sí |  |
| tipo | varchar(23) | sí |  |
| descripcion | text | sí |  |
| cantidad | double | sí |  |
| tarifa | decimal(18,4) | sí |  |
| monto_cent | int(11) | sí |  |
| fecha | date | sí |  |
| fecha_texto | varchar(20) | sí |  |
| chofer | varchar(34) | sí |  |
| guias | longtext | sí |  |
| unidades | int(11) | sí |  |
| notas | longtext | sí |  |
| dos | longtext | sí |  |
| dudas | longtext | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_hechos_entrega</strong> — 32 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| id_id | bigint(20) unsigned | sí | MUL |
| do_numero_id | bigint(20) unsigned | sí | MUL |
| dia | date | sí |  |
| hora | varchar(20) | sí |  |
| proveedor | varchar(21) | sí |  |
| proveedor_texto | varchar(27) | sí |  |
| chofer | varchar(29) | sí |  |
| ulds | int(11) | sí |  |
| guias | int(11) | sí |  |
| kg | double | sí |  |
| kg_fuente | varchar(20) | sí |  |
| horas_creada | varchar(20) | sí |  |
| horas_llegada_mcl | varchar(20) | sí |  |
| horas_cargado | varchar(20) | sí |  |
| horas_llegada_aerolinea | varchar(20) | sí |  |
| horas_fin | varchar(20) | sí |  |
| horas_registro | varchar(20) | sí |  |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| costo_est_cent | int(11) | sí |  |
| fuera_horario | tinyint(1) | sí |  |
| inicio | varchar(20) | sí |  |
| inicio_fuente | varchar(21) | sí |  |
| chofer_horario | varchar(20) | sí |  |
| h | varchar(21) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_hechos_recogida</strong> — 29 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| id_id | bigint(20) unsigned | sí | MUL |
| dia | date | sí |  |
| hora | varchar(20) | sí |  |
| proveedor | varchar(21) | sí |  |
| proveedor_texto | varchar(29) | sí |  |
| chofer | varchar(31) | sí |  |
| cliente | varchar(29) | sí |  |
| awb | varchar(22) | sí |  |
| awb_2nd | varchar(22) | sí |  |
| tipo | varchar(20) | sí |  |
| kg | double | sí |  |
| kg_fuente | varchar(20) | sí |  |
| unidades | int(11) | sí |  |
| viaje_id | varchar(51) | sí |  |
| viaje_guias | int(11) | sí |  |
| tarifa_id | bigint(20) unsigned | sí | MUL |
| costo_var_cent | int(11) | sí |  |
| costo_est_cent | int(11) | sí |  |
| costo_min_cent | int(11) | sí |  |
| sin_tarifa | tinyint(1) | sí |  |
| h | varchar(21) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_horarios</strong> — 32 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| dia | date | sí |  |
| drivers_javier_in | varchar(20) | sí |  |
| drivers_javier_out | varchar(20) | sí |  |
| drivers_alejandro_in | varchar(20) | sí |  |
| drivers_alejandro_out | varchar(20) | sí |  |
| drivers_kemel_in | varchar(20) | sí |  |
| drivers_kemel_out | varchar(20) | sí |  |
| drivers_yoan_in | varchar(20) | sí |  |
| drivers_yoan_out | varchar(20) | sí |  |
| drivers_arnel_in | varchar(20) | sí |  |
| drivers_arnel_out | varchar(20) | sí |  |
| drivers_ale_in | varchar(20) | sí |  |
| drivers_ale_out | varchar(20) | sí |  |
| drivers_michel_in | varchar(20) | sí |  |
| drivers_michel_out | varchar(20) | sí |  |
| drivers_osvaldo_in | varchar(20) | sí |  |
| drivers_osvaldo_out | varchar(20) | sí |  |
| drivers_carlos_in | varchar(20) | sí |  |
| drivers_carlos_out | varchar(20) | sí |  |
| drivers_sixto_in | varchar(20) | sí |  |
| drivers_sixto_out | varchar(20) | sí |  |
| fuente | varchar(28) | sí |  |
| cargado_por | varchar(28) | sí |  |
| cargado_en | datetime(3) | sí |  |
| archivo | varchar(29) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_kpi_dia</strong> — 78 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| dia | date | sí |  |
| recogida_geo_n | int(11) | sí |  |
| recogida_geo_kg | double | sí |  |
| recogida_geo_costo_var_cent | int(11) | sí |  |
| recogida_geo_costo_min_cent | int(11) | sí |  |
| recogida_geo_costo_est_cent | int(11) | sí |  |
| recogida_geo_viajes | int(11) | sí |  |
| recogida_cot_n | int(11) | sí |  |
| recogida_cot_kg | double | sí |  |
| recogida_cot_costo_var_cent | int(11) | sí |  |
| recogida_cot_costo_min_cent | int(11) | sí |  |
| recogida_cot_costo_est_cent | int(11) | sí |  |
| recogida_cot_viajes | int(11) | sí |  |
| recogida_sin_dato_n | int(11) | sí |  |
| recogida_sin_dato_kg | double | sí |  |
| recogida_sin_dato_costo_var_cent | int(11) | sí |  |
| recogida_sin_dato_costo_min_cent | int(11) | sí |  |
| recogida_sin_dato_costo_est_cent | int(11) | sí |  |
| recogida_sin_dato_viajes | int(11) | sí |  |
| recogida_cliente_n | int(11) | sí |  |
| recogida_cliente_kg | double | sí |  |
| recogida_cliente_costo_var_cent | int(11) | sí |  |
| recogida_cliente_costo_min_cent | int(11) | sí |  |
| recogida_cliente_costo_est_cent | int(11) | sí |  |
| recogida_cliente_viajes | int(11) | sí |  |
| recogida_sin_asignar_n | int(11) | sí |  |
| recogida_sin_asignar_kg | double | sí |  |
| recogida_sin_asignar_costo_var_cent | int(11) | sí |  |
| recogida_sin_asignar_costo_min_cent | int(11) | sí |  |
| recogida_sin_asignar_costo_est_cent | int(11) | sí |  |
| recogida_sin_asignar_viajes | int(11) | sí |  |
| entrega_geo_n | int(11) | sí |  |
| entrega_geo_kg | double | sí |  |
| entrega_geo_ulds | int(11) | sí |  |
| entrega_geo_costo_est_cent | int(11) | sí |  |
| entrega_cot_n | int(11) | sí |  |
| entrega_cot_kg | double | sí |  |
| entrega_cot_ulds | int(11) | sí |  |
| entrega_cot_costo_est_cent | int(11) | sí |  |
| entrega_sin_dato_n | int(11) | sí |  |
| entrega_sin_dato_kg | double | sí |  |
| entrega_sin_dato_ulds | int(11) | sí |  |
| entrega_sin_dato_costo_est_cent | int(11) | sí |  |
| entrega_sin_asignar_n | int(11) | sí |  |
| entrega_sin_asignar_kg | double | sí |  |
| entrega_sin_asignar_ulds | int(11) | sí |  |
| entrega_sin_asignar_costo_est_cent | int(11) | sí |  |
| semana_cot_camiones | int(11) | sí |  |
| semana_cot_camiones_fuente | varchar(20) | sí |  |
| semana_cot_contratados | int(11) | sí |  |
| semana_cot_adicionales | int(11) | sí |  |
| semana_cot_no_usados | int(11) | sí |  |
| semana_cot_viajes_fuera | int(11) | sí |  |
| semana_cot_sin_horario | int(11) | sí |  |
| semana_cot_horario_cargado | tinyint(1) | sí |  |
| semana_cot_costo | longtext | sí |  |
| semana_cot_tarifa_id | bigint(20) unsigned | sí | MUL |
| sin_asignar_go_pack_logistics | int(11) | sí |  |
| sin_asignar_go_pack | int(11) | sí |  |
| sin_asignar_ssp | int(11) | sí |  |
| sin_asignar_mincurl | int(11) | sí |  |
| sin_asignar_d_m | int(11) | sí |  |
| sin_asignar_ivi_logistics | int(11) | sí |  |
| sin_asignar_global_tranz | int(11) | sí |  |
| sin_asignar_go_p | int(11) | sí |  |
| sin_asignar_rock_it | int(11) | sí |  |
| sin_asignar_skynet | int(11) | sí |  |
| sin_asignar_double_fs | int(11) | sí |  |
| sin_asignar_ac_carrier | int(11) | sí |  |
| h | varchar(21) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_meta</strong> — 16 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| por | varchar(20) | sí |  |
| borrados | int(11) | sí |  |
| hasta | date | sí |  |
| desde | date | sí |  |
| segundos | int(11) | sí |  |
| entregas | int(11) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| escritos | int(11) | sí |  |
| recogidas | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_pedidos</strong> — 21 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| desde | date | sí |  |
| hasta | date | sí |  |
| por_id | bigint(20) unsigned | sí | MUL |
| creado_en | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| resultado_actualizado_en | datetime(3) | sí |  |
| resultado_desde | date | sí |  |
| resultado_hasta | date | sí |  |
| resultado_por_id | bigint(20) unsigned | sí | MUL |
| resultado_segundos | int(11) | sí |  |
| resultado_recogidas | int(11) | sí |  |
| resultado_entregas | int(11) | sí |  |
| resultado_escritos | int(11) | sí |  |
| resultado_borrados | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_proveedores</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| nombre | varchar(29) | sí |  |
| cobra | tinyint(1) | sí |  |
| creado_en | datetime(3) | sí |  |
| alias | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_proveedores_vendors</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| estado | varchar(20) | sí |  |
| creado_en | datetime(3) | sí |  |
| nombre | varchar(27) | sí |  |
| retiro_default | tinyint(1) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_proveedor_handling_exclusiones</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| guia | varchar(22) | sí |  |
| concepto | varchar(20) | sí |  |
| motivo | varchar(154) | sí |  |
| origen | varchar(42) | sí |  |
| creado_en | datetime(3) | sí |  |
| origen_creado_por_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_proveedor_usuarios</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| uid_id | bigint(20) unsigned | sí | MUL |
| correo | varchar(35) | sí |  |
| nombre | varchar(29) | sí |  |
| proveedor_id | bigint(20) unsigned | sí | MUL |
| rol | varchar(22) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_tarifas</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| proveedor | varchar(20) | sí |  |
| vigente_desde | date | sí |  |
| reglas | longtext | sí |  |
| nota | varchar(184) | sí |  |
| creado_por | varchar(71) | sí |  |
| creado_en | datetime(3) | sí |  |
| vigente_hasta | date | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_ts_config</strong> — 19 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| accesos | longtext | sí |  |
| alerta_para | longtext | sí |  |
| alerta_hora | varchar(20) | sí |  |
| aviso_min | int(11) | sí |  |
| tolerancia_min | int(11) | sí |  |
| radio_m | int(11) | sí |  |
| jornada_h | int(11) | sí |  |
| mcl_longitud | double | sí |  |
| mcl_latitud | double | sí |  |
| origen_actualizado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_en | datetime(3) | sí |  |
| proveedores | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_ts_dias</strong> — 15 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| envio | longtext | sí |  |
| historico | tinyint(1) | sí |  |
| fuente | varchar(37) | sí |  |
| nota | varchar(190) | sí |  |
| actualizado_por | varchar(44) | sí |  |
| actualizado_en | datetime(3) | sí |  |
| avisos_no_llegada | longtext | sí |  |
| alerta_22 | longtext | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_ts_dias_cambios_enviados</strong> — 11 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| por_id | bigint(20) unsigned | sí | MUL |
| en | datetime(3) | sí |  |
| envio_id | bigint(20) unsigned | sí | MUL |
| correos | longtext | sí |  |
| whatsapp | tinyint(1) | sí |  |
| camiones | longtext | sí |  |
| motivo | varchar(30) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_ts_dias_camiones</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| origen_id | varchar(20) | sí |  |
| hora | varchar(20) | sí |  |
| equipo | varchar(20) | sí |  |
| proveedor | varchar(20) | sí |  |
| nota | varchar(137) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_ts_dias_llegadas</strong> — 21 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| origen_id | varchar(30) | sí |  |
| chofer | varchar(29) | sí |  |
| proveedor | varchar(20) | sí |  |
| equipo | varchar(20) | sí |  |
| hora | varchar(20) | sí |  |
| en | datetime(3) | sí |  |
| origen | varchar(20) | sí |  |
| camion_id | varchar(20) | sí |  |
| dist_m | int(11) | sí |  |
| sin_ubicacion | tinyint(1) | sí |  |
| lejos | tinyint(1) | sí |  |
| nuevo | tinyint(1) | sí |  |
| por_id | bigint(20) unsigned | sí | MUL |
| motivo | varchar(44) | sí |  |
| anulada | tinyint(1) | sí |  |
| anulada_por_id | bigint(20) unsigned | sí | MUL |
| anulada_motivo | varchar(32) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_ts_dias_plan</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| hora | varchar(20) | sí |  |
| equipo | varchar(20) | sí |  |
| proveedor | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_ts_dias_ultimo_enviado</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| hora | varchar(20) | sí |  |
| equipo | varchar(20) | sí |  |
| proveedor | varchar(20) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_ts_envios</strong> — 18 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| dia | date | sí |  |
| por | varchar(44) | sí |  |
| por_nombre | varchar(23) | sí |  |
| creado_en | datetime(3) | sí |  |
| motivo | varchar(30) | sí |  |
| whatsapp | tinyint(1) | sí |  |
| estado | varchar(20) | sí |  |
| tipo | varchar(20) | sí |  |
| atendido_en | datetime(3) | sí |  |
| enviado_en | datetime(3) | sí |  |
| error | varchar(37) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_ts_envios_correos</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| proveedor | varchar(20) | sí |  |
| para | longtext | sí |  |
| gmail_id | varchar(26) | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_ts_llegadas</strong> — 24 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| origen | varchar(20) | sí |  |
| chofer | varchar(29) | sí |  |
| proveedor | varchar(20) | sí |  |
| equipo | varchar(20) | sí |  |
| nuevo | tinyint(1) | sí |  |
| latitud | double | sí |  |
| longitud | double | sí |  |
| precision | int(11) | sí |  |
| creado_en_ts | datetime(3) | sí |  |
| estado | varchar(20) | sí |  |
| dist_m | int(11) | sí |  |
| hora | varchar(20) | sí |  |
| atendido_en | datetime(3) | sí |  |
| dia | date | sí |  |
| camion_id | varchar(20) | sí |  |
| motivo | varchar(44) | sí |  |
| por_id | bigint(20) unsigned | sí | MUL |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>transp_ts_publico</strong> — 9 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| proveedores | longtext | sí |  |
| actualizado_en | datetime(3) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>uld_armado_ulds</strong> — 32 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_id_origen | varchar(80) | sí |  |
| uld_numero | varchar(20) | sí |  |
| conf | varchar(20) | sí |  |
| tipo | varchar(20) | sí |  |
| max_peso_kg | int(11) | sí |  |
| tara_kg | int(11) | sí |  |
| destino | varchar(22) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(48) | sí |  |
| awb_numbers | longtext | sí |  |
| estado | varchar(20) | sí |  |
| notas | varchar(41) | sí |  |
| gross_peso_manual_en | datetime(3) | sí |  |
| gross_peso_manual_por | varchar(45) | sí |  |
| gross_peso_manual | int(11) | sí |  |
| av_total_piezas | int(11) | sí |  |
| av_total_peso_kg | decimal(18,4) | sí |  |
| av_fuente_vuelo_id | bigint(20) unsigned | sí | MUL |
| av_fuente_vuelo_numero | varchar(20) | sí |  |
| av_fuente_vuelo_etd | datetime(3) | sí |  |
| av_fuente_pallet_tag_id | bigint(20) unsigned | sí | MUL |
| av_fuente_pallet_tag_id_origen | varchar(80) | sí |  |
| av_imported_en | datetime(3) | sí |  |
| av_imported_por | varchar(44) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>uld_armado_ulds_av_lineas</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| awb_numero | varchar(22) | sí |  |
| piezas | int(11) | sí |  |
| peso_kg | double | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>uld_kpi_posiciones</strong> — 26 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| uld_id | bigint(20) unsigned | sí | MUL |
| uld_numero | varchar(20) | sí |  |
| uld_creado_en | datetime(3) | sí |  |
| tipo_elemento | varchar(20) | sí |  |
| md_ld | varchar(20) | sí |  |
| vuelo_id | bigint(20) unsigned | sí | MUL |
| vuelo_numero | varchar(20) | sí |  |
| aerolinea | varchar(95) | sí |  |
| destino | varchar(20) | sí |  |
| tipo_vuelo | varchar(20) | sí |  |
| fecha_vuelo | datetime(3) | sí |  |
| kilos_gross | double | sí |  |
| kilos_chw | double | sí |  |
| importado_av | tinyint(1) | sí |  |
| cant_awbs | int(11) | sí |  |
| cant_piezas | int(11) | sí |  |
| cliente_id | bigint(20) unsigned | sí | MUL |
| cliente_nombre | varchar(29) | sí |  |
| h | varchar(26) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>uld_kpi_posiciones_guias</strong> — 7 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| padre_id | bigint(20) unsigned | no | MUL |
| awb | varchar(22) | sí |  |
| kg_gross | double | sí |  |
| kg_chw | double | sí |  |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>uld_manual_entries</strong> — 13 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| creado_en | datetime(3) | sí |  |
| cliente_nombre | varchar(28) | sí |  |
| uld_aerolinea | varchar(39) | sí |  |
| awb | varchar(22) | sí |  |
| uld_code | varchar(22) | sí |  |
| creado_por | varchar(45) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>uld_returns</strong> — 30 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| proof_url | text | sí |  |
| uld_codes | longtext | sí |  |
| notas | varchar(26) | sí |  |
| proof_nombre_archivo | varchar(61) | sí |  |
| pdf_all_codes | longtext | sí |  |
| returned_en | datetime(3) | sí |  |
| returned_por | varchar(20) | sí |  |
| subido_en | datetime(3) | sí |  |
| declared_total | int(11) | sí |  |
| declared_total_origen_fuente | varchar(56) | sí |  |
| declared_total_origen_fecha | datetime(3) | sí |  |
| declared_total_origen_por_id | bigint(20) unsigned | sí | MUL |
| correccion_auditoria | longtext | sí |  |
| returned_en_fuente | varchar(20) | sí |  |
| returned_en_ocr | varchar(190) | sí |  |
| filas_en_papel | int(11) | sí |  |
| diferencia_contra_papel | int(11) | sí |  |
| lineas_manuales | longtext | sí |  |
| orphan_clientes_pmc784235y | varchar(20) | sí |  |
| orphan_clientes_pmc324425y | varchar(20) | sí |  |
| orphan_clientes_pmc234145y | varchar(20) | sí |  |
| orphan_clientes_pmc27391ff | varchar(20) | sí |  |
| orphan_clientes_pmc155185y | varchar(20) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>uld_return_documentos</strong> — 21 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| recibido_por | varchar(27) | sí |  |
| remarks | varchar(29) | sí |  |
| aerolinea | varchar(44) | sí |  |
| clientes | longtext | sí |  |
| fecha | datetime(3) | sí |  |
| uld_codes | longtext | sí |  |
| uld_cantidad | int(11) | sí |  |
| printed_cantidad | int(11) | sí |  |
| pdf_url | text | sí |  |
| pdf_nombre_archivo | varchar(57) | sí |  |
| almacenaje_path | varchar(78) | sí |  |
| creado_en | datetime(3) | sí |  |
| creado_por | varchar(45) | sí |  |
| version | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

<details><summary><strong>uld_tipos</strong> — 14 columnas</summary>

| Columna | Tipo | Nulo | Clave |
|---|---|---|---|
| id | bigint(20) unsigned | no | PRI |
| id_origen | varchar(80) | sí | UNI |
| estado_id | bigint(20) unsigned | sí | MUL |
| conf | varchar(20) | sí |  |
| tipo | varchar(20) | sí |  |
| max_peso_kg | int(11) | sí |  |
| tara_kg | int(11) | sí |  |
| creado_en | datetime(3) | sí |  |
| pivots_latam | int(11) | sí |  |
| pivots_avianca | int(11) | sí |  |
| creado_por_id | bigint(20) unsigned | sí | MUL |
| actualizado_por_id | bigint(20) unsigned | sí | MUL |
| created_at | timestamp | sí |  |
| updated_at | timestamp | sí |  |

</details>

