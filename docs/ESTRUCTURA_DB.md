# Estructura de la base de datos (WMS MCL)

Generado por `php artisan wms:estructura-db` leyendo la base real (wms_mcl, 2026-12-15). **No editar a mano.**

**35 tablas · 100 claves foráneas · 53 triggers · 7 restricciones CHECK · 22 tablas con `estado_id`.**

Reglas que atraviesan todo el esquema: ninguna tabla de negocio permite `DELETE` (trigger `*_no_delete`); toda tabla con `estado_id` valida el cambio de estado contra `estado_transiciones` (trigger `*_transicion`); `auditoria_movimientos`, `historial_estados` y `correcciones` son además inmutables (no se actualizan). Los nombres están en español y en plural; la clave foránea es `<tabla_singular>_id`.

## 1. Tablas por módulo

### Nucleo: estados, auditoria y correcciones

| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |
|---|---|---:|---:|---|---|
| **auditoria_movimientos** | Bitacora inmutable de todo movimiento (antes/despues, IP, motivo) | 12 | 264 | `usuario_id` → usuarios | inmutable, no-borrar, CHECK |
| **correcciones** | Libro inmutable de correcciones de campos y estados forzados | 10 | 0 | `revierte_id` → correcciones<br>`usuario_id` → usuarios | inmutable, no-borrar |
| **estados** | Catalogo unico de estados por tipo de elemento (usuario, vuelo, guia...) | 12 | 58 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios | no-borrar |
| **estado_transiciones** | Maquina de estados en datos: a que estado puede pasar cada estado | 10 | 76 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_destino_id` → estados<br>`estado_origen_id` → estados | no-borrar |
| **historial_estados** | Linea de tiempo inmutable de cada cambio de estado (quien, cuando, motivo) | 8 | 125 | `estado_anterior_id` → estados<br>`estado_nuevo_id` → estados<br>`usuario_id` → usuarios | inmutable, no-borrar |
| **puntos_no_retorno** | Reglas editables: desde que estado ya no se corrige | 11 | 8 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_bloqueante_id` → estados<br>`estado_id` → estados | transiciones, no-borrar |

### Acceso y configuracion

| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |
|---|---|---:|---:|---|---|
| **modulos** | Modulos del sistema (administracion, aereo, almacen, maritimo) | 8 | 5 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **numeraciones** | Contadores de documentos (factura, recibo...), solo avanzan | 12 | 4 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **parametros** | Parametros de configuracion con tipo, rango y valor por defecto | 15 | 4 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **permisos** | Permisos modulo.recurso.accion (algunos marcados externos) | 10 | 70 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`modulo_id` → modulos | transiciones, no-borrar |
| **recuperaciones_clave** | Enlaces de recuperacion de clave (solo el hash, de un solo uso) | 8 | 0 | `usuario_id` → usuarios | no-borrar |
| **roles** | Roles (ambito interno o cliente) | 10 | 4 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **rol_permiso** | Que permisos tiene cada rol (quitar = inactivo) | 8 | 117 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`permiso_id` → permisos<br>`rol_id` → roles | transiciones, no-borrar |
| **usuarios** | Usuarios; los externos pertenecen a UN cliente | 15 | 2 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **usuario_rol** | Que roles tiene cada usuario (quitar = inactivo) | 8 | 2 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`rol_id` → roles<br>`usuario_id` → usuarios | transiciones, no-borrar |

### Maestros compartidos

| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |
|---|---|---:|---:|---|---|
| **aerolineas** | Aerolineas y su prefijo de guia | 9 | 1 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **aeropuertos** | Aeropuertos con zona horaria | 11 | 6 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **clientes** | Maestro unico de clientes | 14 | 1 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **cliente_contactos** | Contactos de un cliente (uno principal) | 13 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **cliente_direcciones** | Direcciones de un cliente (fiscal, comercial, entrega, retiro) | 14 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |

### Carga aerea

| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |
|---|---|---:|---:|---|---|
| **aereo_bookings** | Reservas de un cliente en un vuelo | 11 | 1 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`tipo_booking_id` → aereo_tipos_booking<br>`vuelo_id` → aereo_vuelos | transiciones, no-borrar |
| **aereo_bultos** | Bultos escaneados en una recepcion (nunca se borran: se anulan) | 14 | 2 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`recepcion_id` → aereo_recepciones | transiciones, no-borrar, CHECK |
| **aereo_clientes_config** | Configuracion aerea de cada cliente | 11 | 0 | `actualizado_por_id` → usuarios<br>`cliente_id` → clientes<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`tipo_booking_defecto_id` → aereo_tipos_booking | transiciones, no-borrar |
| **aereo_guias** | Guias aereas (AWB): unidad que se recibe y despacha | 15 | 2 | `actualizado_por_id` → usuarios<br>`booking_id` → aereo_bookings<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar, CHECK |
| **aereo_recepciones** | Recepcion fisica de una guia en bodega | 9 | 1 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados<br>`guia_id` → aereo_guias<br>`tipo_carga_id` → aereo_tipos_carga | transiciones, no-borrar |
| **aereo_tipos_booking** | Catalogo de tipos de booking | 9 | 4 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **aereo_tipos_carga** | Catalogo de tipos de carga de una recepcion | 8 | 2 | `actualizado_por_id` → usuarios<br>`creado_por_id` → usuarios<br>`estado_id` → estados | transiciones, no-borrar |
| **aereo_vuelos** | Vuelos de una aerolinea (horas en UTC) | 13 | 3 | `actualizado_por_id` → usuarios<br>`aerolinea_id` → aerolineas<br>`creado_por_id` → usuarios<br>`destino_aeropuerto_id` → aeropuertos<br>`estado_id` → estados<br>`origen_aeropuerto_id` → aeropuertos | transiciones, no-borrar, CHECK |

### Framework (tecnicas)

| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |
|---|---|---:|---:|---|---|
| **cache** | Cache del framework | 3 | 2 | — | — |
| **cache_locks** | Bloqueos de cache del framework | 3 | 0 | — | — |
| **failed_jobs** | Trabajos fallidos del framework | 7 | 0 | — | — |
| **jobs** | Cola de trabajos del framework | 7 | 0 | — | — |
| **job_batches** | Lotes de trabajos del framework | 10 | 0 | — | — |
| **migrations** | Registro de migraciones aplicadas | 3 | 17 | — | — |
| **sessions** | Sesiones del framework (unica excepcion a no-borrado) | 6 | 17 | — | — |

## 2. Diagrama de relaciones

Se omiten las flechas hacia `estados` (las tienen todas las tablas con `estado_id`) y hacia `usuarios` de las bitácoras, para que se lea.

```mermaid
erDiagram
    usuarios ||--o{ aereo_bookings : "actualizado_por_id"
    clientes ||--o{ aereo_bookings : "cliente_id"
    usuarios ||--o{ aereo_bookings : "creado_por_id"
    aereo_tipos_booking ||--o{ aereo_bookings : "tipo_booking_id"
    aereo_vuelos ||--o{ aereo_bookings : "vuelo_id"
    usuarios ||--o{ aereo_bultos : "actualizado_por_id"
    usuarios ||--o{ aereo_bultos : "creado_por_id"
    aereo_recepciones ||--o{ aereo_bultos : "recepcion_id"
    usuarios ||--o{ aereo_clientes_config : "actualizado_por_id"
    clientes ||--o{ aereo_clientes_config : "cliente_id"
    usuarios ||--o{ aereo_clientes_config : "creado_por_id"
    aereo_tipos_booking ||--o{ aereo_clientes_config : "tipo_booking_defecto_id"
    usuarios ||--o{ aereo_guias : "actualizado_por_id"
    aereo_bookings ||--o{ aereo_guias : "booking_id"
    usuarios ||--o{ aereo_guias : "creado_por_id"
    usuarios ||--o{ aereo_recepciones : "actualizado_por_id"
    usuarios ||--o{ aereo_recepciones : "creado_por_id"
    aereo_guias ||--o{ aereo_recepciones : "guia_id"
    aereo_tipos_carga ||--o{ aereo_recepciones : "tipo_carga_id"
    usuarios ||--o{ aereo_tipos_booking : "actualizado_por_id"
    usuarios ||--o{ aereo_tipos_booking : "creado_por_id"
    usuarios ||--o{ aereo_tipos_carga : "actualizado_por_id"
    usuarios ||--o{ aereo_tipos_carga : "creado_por_id"
    usuarios ||--o{ aereo_vuelos : "actualizado_por_id"
    aerolineas ||--o{ aereo_vuelos : "aerolinea_id"
    usuarios ||--o{ aereo_vuelos : "creado_por_id"
    aeropuertos ||--o{ aereo_vuelos : "destino_aeropuerto_id"
    aeropuertos ||--o{ aereo_vuelos : "origen_aeropuerto_id"
    usuarios ||--o{ aerolineas : "actualizado_por_id"
    usuarios ||--o{ aerolineas : "creado_por_id"
    usuarios ||--o{ aeropuertos : "actualizado_por_id"
    usuarios ||--o{ aeropuertos : "creado_por_id"
    usuarios ||--o{ clientes : "actualizado_por_id"
    usuarios ||--o{ clientes : "creado_por_id"
    usuarios ||--o{ cliente_contactos : "actualizado_por_id"
    clientes ||--o{ cliente_contactos : "cliente_id"
    usuarios ||--o{ cliente_contactos : "creado_por_id"
    usuarios ||--o{ cliente_direcciones : "actualizado_por_id"
    clientes ||--o{ cliente_direcciones : "cliente_id"
    usuarios ||--o{ cliente_direcciones : "creado_por_id"
    correcciones ||--o{ correcciones : "revierte_id"
    usuarios ||--o{ estados : "actualizado_por_id"
    usuarios ||--o{ estados : "creado_por_id"
    usuarios ||--o{ estado_transiciones : "actualizado_por_id"
    usuarios ||--o{ estado_transiciones : "creado_por_id"
    usuarios ||--o{ modulos : "actualizado_por_id"
    usuarios ||--o{ modulos : "creado_por_id"
    usuarios ||--o{ numeraciones : "actualizado_por_id"
    usuarios ||--o{ numeraciones : "creado_por_id"
    usuarios ||--o{ parametros : "actualizado_por_id"
    usuarios ||--o{ parametros : "creado_por_id"
    usuarios ||--o{ permisos : "actualizado_por_id"
    usuarios ||--o{ permisos : "creado_por_id"
    modulos ||--o{ permisos : "modulo_id"
    usuarios ||--o{ puntos_no_retorno : "actualizado_por_id"
    usuarios ||--o{ puntos_no_retorno : "creado_por_id"
    usuarios ||--o{ roles : "actualizado_por_id"
    usuarios ||--o{ roles : "creado_por_id"
    usuarios ||--o{ rol_permiso : "actualizado_por_id"
    usuarios ||--o{ rol_permiso : "creado_por_id"
    permisos ||--o{ rol_permiso : "permiso_id"
    roles ||--o{ rol_permiso : "rol_id"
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
| aereo_bookings | `actualizado_por_id` | usuarios |
| aereo_bookings | `cliente_id` | clientes |
| aereo_bookings | `creado_por_id` | usuarios |
| aereo_bookings | `estado_id` | estados |
| aereo_bookings | `tipo_booking_id` | aereo_tipos_booking |
| aereo_bookings | `vuelo_id` | aereo_vuelos |
| aereo_bultos | `actualizado_por_id` | usuarios |
| aereo_bultos | `creado_por_id` | usuarios |
| aereo_bultos | `estado_id` | estados |
| aereo_bultos | `recepcion_id` | aereo_recepciones |
| aereo_clientes_config | `actualizado_por_id` | usuarios |
| aereo_clientes_config | `cliente_id` | clientes |
| aereo_clientes_config | `creado_por_id` | usuarios |
| aereo_clientes_config | `estado_id` | estados |
| aereo_clientes_config | `tipo_booking_defecto_id` | aereo_tipos_booking |
| aereo_guias | `actualizado_por_id` | usuarios |
| aereo_guias | `booking_id` | aereo_bookings |
| aereo_guias | `creado_por_id` | usuarios |
| aereo_guias | `estado_id` | estados |
| aereo_recepciones | `actualizado_por_id` | usuarios |
| aereo_recepciones | `creado_por_id` | usuarios |
| aereo_recepciones | `estado_id` | estados |
| aereo_recepciones | `guia_id` | aereo_guias |
| aereo_recepciones | `tipo_carga_id` | aereo_tipos_carga |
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
| aerolineas | `actualizado_por_id` | usuarios |
| aerolineas | `creado_por_id` | usuarios |
| aerolineas | `estado_id` | estados |
| aeropuertos | `actualizado_por_id` | usuarios |
| aeropuertos | `creado_por_id` | usuarios |
| aeropuertos | `estado_id` | estados |
| auditoria_movimientos | `usuario_id` | usuarios |
| clientes | `actualizado_por_id` | usuarios |
| clientes | `creado_por_id` | usuarios |
| clientes | `estado_id` | estados |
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
| estados | `actualizado_por_id` | usuarios |
| estados | `creado_por_id` | usuarios |
| estado_transiciones | `actualizado_por_id` | usuarios |
| estado_transiciones | `creado_por_id` | usuarios |
| estado_transiciones | `estado_destino_id` | estados |
| estado_transiciones | `estado_origen_id` | estados |
| historial_estados | `estado_anterior_id` | estados |
| historial_estados | `estado_nuevo_id` | estados |
| historial_estados | `usuario_id` | usuarios |
| modulos | `actualizado_por_id` | usuarios |
| modulos | `creado_por_id` | usuarios |
| modulos | `estado_id` | estados |
| numeraciones | `actualizado_por_id` | usuarios |
| numeraciones | `creado_por_id` | usuarios |
| numeraciones | `estado_id` | estados |
| parametros | `actualizado_por_id` | usuarios |
| parametros | `creado_por_id` | usuarios |
| parametros | `estado_id` | estados |
| permisos | `actualizado_por_id` | usuarios |
| permisos | `creado_por_id` | usuarios |
| permisos | `estado_id` | estados |
| permisos | `modulo_id` | modulos |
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
| aereo_bultos | aereo_bultos_unico_por_recepcion | recepcion_id,numero_pieza |
| aereo_clientes_config | aereo_clientes_config_cliente_id_unique | cliente_id |
| aereo_guias | aereo_guias_unica_por_booking | booking_id,awb_normalizado |
| aereo_tipos_booking | aereo_tipos_booking_codigo_unique | codigo |
| aereo_tipos_carga | aereo_tipos_carga_codigo_unique | codigo |
| aereo_vuelos | aereo_vuelos_unico | aerolinea_id,numero_vuelo,salida_programada |
| aerolineas | aerolineas_codigo_iata_unique | codigo_iata |
| aerolineas | aerolineas_prefijo_awb_unique | prefijo_awb |
| aeropuertos | aeropuertos_codigo_iata_unique | codigo_iata |
| clientes | clientes_codigo_unique | codigo |
| estados | estados_entidad_codigo_unique | entidad,codigo |
| estado_transiciones | estado_transiciones_estado_origen_id_estado_destino_id_unique | estado_origen_id,estado_destino_id |
| failed_jobs | failed_jobs_uuid_unique | uuid |
| modulos | modulos_codigo_unique | codigo |
| numeraciones | numeraciones_codigo_unique | codigo |
| parametros | parametros_clave_unique | clave |
| permisos | permisos_codigo_unique | codigo |
| recuperaciones_clave | recuperaciones_clave_token_hash_unique | token_hash |
| roles | roles_codigo_unique | codigo |
| rol_permiso | rol_permiso_rol_id_permiso_id_unique | rol_id,permiso_id |
| usuarios | usuarios_email_unique | email |
| usuario_rol | usuario_rol_usuario_id_rol_id_unique | usuario_id,rol_id |

## 5. Restricciones CHECK (calidad de datos en la base)

| Tabla | Restricción | Condición |
|---|---|---|
| aereo_bultos | chk_bulto_pieza | ``numero_pieza` >= 1` |
| aereo_guias | chk_guia_pesos | ``peso_bruto_kg` >= 0 and `peso_cobrable_kg` >= 0` |
| aereo_guias | chk_guia_awb | ``awb_normalizado` regexp '^[0-9]{11}$'` |
| aereo_vuelos | chk_vuelo_aeropuertos | ``origen_aeropuerto_id` <> `destino_aeropuerto_id`` |
| aereo_vuelos | chk_vuelo_corte | ``corte_documentos` is null or `corte_documentos` <= `salida_programada`` |
| auditoria_movimientos | valores_anteriores | `json_valid(`valores_anteriores`)` |
| auditoria_movimientos | valores_nuevos | `json_valid(`valores_nuevos`)` |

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

