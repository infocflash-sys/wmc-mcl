# WMS MCL (propio) — plan por fases

Base de análisis: `../../wms/CIRCUITO_ESTADOS_Y_REPLICA.md` (circuito, 18 defectos a corregir, reglas que se conservan) y `../../wms/MODULOS.md`.
Reglas: ver `../CLAUDE.md`. Principio: respetar el circuito de la plataforma de referencia, pero con **máquinas de estado explícitas**, integridad referencial y eventos auditados.

| Fase | Contenido | Estado |
|---|---|---|
| **0 — Fundación** | Laravel 13 + MariaDB 11.4 en Docker, usuarios, login (límite de intentos), roles y permisos por módulo, catálogo de estados, auditoría inmutable, protección "nunca se borra" a nivel de base. | **Hecha (2026-12-14)**, 26 pruebas OK |
| **1 — Maestros + Aéreo núcleo** | Transiciones de estado definidas en datos (`estado_transiciones`) + historial de estados. Maestros: clientes, aerolíneas, aeropuertos. Aéreo: vuelos, bookings, guías (AWB, 2 tramos), recepción documental/física, bultos. Estados explícitos (§3 del documento de circuito). | En curso: **hecho** máquina de estados + historial y Maestros (clientes, aerolíneas, aeropuertos; 33 pruebas OK); **hecho** Aéreo núcleo en el modelo y las reglas (vuelos, bookings, guías, recepciones, bultos; 48 pruebas OK); **hecho** front completo del Aéreo (panel con KPIs y alertas, vuelos, bookings, guías, recepciones y bultos con acciones de estado y motivo, historial, permisos; 58 pruebas OK); **sigue** Fase 2 facturación |
| **1b — Administración y contingencia** (pedido 2026-12-16, antes de seguir con módulos operativos) | Autonomía sin desarrollador: (1) usuarios completos, (2) ABM de roles y permisos, (3) ABM de estados y transiciones, (4) parámetros del sistema, (5) clientes completos, (6) corrección controlada con permiso `corregir` y tabla editable `puntos_no_retorno`, (7) ficha de auditoría por registro con reversión segura. | En curso: **hechas 1** (usuarios completos), **2** (ABM de roles y permisos con rol de sistema protegido y sin escalada de privilegios) **3** (ABM de estados y transiciones con protecciones) **4** (parámetros editables, numeraciones atómicas, catálogos de tipos) **5** (ficha del cliente: contactos, direcciones, notas y configuración aérea) **6** (corrección controlada con puntos de no retorno editables y forzado de estado) **y 7** (ficha de auditoría por registro con reversión segura de correcciones) — módulo de Administración y contingencia COMPLETO **+ seguridad de acceso** (captcha, anti-bots, CSP; ver `docs/SEGURIDAD.md`); 122 pruebas OK |
| **2 — Tarifario y liquidación previa** (decisión del usuario 2026-12-16: el tarifario va con la liquidación, no con la factura) | Tarifario versionado por cliente/aerolínea (como `air_rate_schedule` + overrides), cargos automáticos al cerrar el vuelo (unicidad `unidad+concepto+versión`) = **liquidación**, revisable y corregible antes de facturar. | Pendiente |
| **2b — Facturación** | La factura es el **producto de la liquidación**: replica sus valores (snapshot inmutable) con validez legal. Una por vuelo+cliente, numeración secuencial, notas de crédito, recibos e imputaciones (cobranza), tablero de pendientes. | Pendiente (al final, orden pedido por el usuario) |
| **3 — Operación aérea** | ULD (cierre obligatorio), screening y K9 con cola de resolución, holds con SLA, DO y tracking del camión (6 hitos con GPS/foto). | Pendiente |
| **4 — Almacén** | Recibos de almacén (WR), despachos en contenedor, servicios de bodega, un solo pipeline cargo→factura. | Pendiente |
| **5 — Marítimo** | **Decisión del usuario (2026-12-16): módulo aparte, con tablas propias (`maritimo_*`) relacionadas con `clientes`, `estados`, `documentos` y auditoría.** Maqueta en `public/maqueta-maritimo.html`. En la referencia hay acceso `seafreight` (15 usuarios cliente de LI-Sodimac y personal) pero **ninguna colección con datos** (relevamiento 2026-12-16): se diseña con las reglas que aporte el usuario. | Pendiente de requisitos |
| **6 — Integraciones** | Lectura de hojas de clientes, API para clientes, mails de screening, interfaz con contabilidad. | Pendiente |

## Decisiones de diseño
- **MariaDB 11.4** (decisión del usuario): triggers `SIGNAL` para no-borrado y transiciones; el usuario de la app en producción no debe tener DROP/ALTER (TRUNCATE no dispara triggers).
- **Estados en catálogo** (`estados`, por `entidad`) y **transiciones permitidas en datos** (`estado_transiciones`); cada cambio deja una fila en `historial_estados` (línea de tiempo relacional) además de la auditoría general.
- **Auditoría doble**: aplicación (rasgo `Auditable`) y base (triggers que impiden alterarla).
- **Relaciones con estado** (`usuario_rol`, `rol_permiso`): quitar = pasar a `inactivo`.
- **Permisos** `modulo.recurso.accion` comprobados por middleware.
- **IDs numéricos**, fechas UTC, claves con hash, correo único sin distinguir mayúsculas.

## Pendientes conocidos de Fase 0
- Pantalla para editar los permisos de cada rol (hoy solo consulta; se asignan por seeder).
- Recuperación de clave y doble factor (opcional); forzar cambio de la clave inicial.
- Decidir si un correo puede reutilizarse tras desactivar la cuenta (hoy es único para siempre).

## Preguntas abiertas a validar con el usuario (ver §6 del documento de circuito)
Significado de `flight_status` vacío y `hold=pending`; si `dispatched` del vuelo es cierre administrativo; zona horaria operativa; cómo se cobra hoy (Ratio/TusFacturas/banco) para el módulo de cobranza; alcance de la réplica (¿Tampa/AV, almacén, bodega?); reglas completas del motor de tarifas.

## Defectos de la plataforma de referencia ya corregidos en el núcleo aéreo (ver §4 de `wms/CIRCUITO_ESTADOS_Y_REPLICA.md`)
- **#3 Booking sin estado real** → máquina de estados explícita; el estado del booking se deriva de sus guías.
- **#4 El despacho del vuelo no se propaga** → un vuelo no se cierra con guías activas sin despachar (el error lista los AWB).
- **#6 Peso cobrable erróneo** → se rechaza un cobrable > 5× el bruto salvo aprobación explícita.
- **#8 Integridad referencial** → claves foráneas reales; bookings siempre con vuelo; bultos anulados en vez de borrados.
- **#13 Banderas mezcladas** → estados en catálogo, un solo campo de estado por entidad.
- **#18 Zona horaria** → fechas UTC y zona horaria declarada por aeropuerto.
- Además: CHECK en base (origen≠destino, corte≤salida, AWB de 11 dígitos, pesos ≥ 0) y cierre forzado de recepción con motivo.
Pendientes de este módulo: armado en ULD obligatorio para despachar (Fase 3), holds, screening, DO/tracking.

## Requisito nuevo (2026-12-16, dicho por el usuario): perfil único de CLIENTES con autogestión
La plataforma tiene un **perfil de cliente** donde los propios clientes **hacen sus cargas e importan Excel con datos**. En el análisis de la referencia había señales (el rol `client` es el más numeroso: 40 de 73 usuarios; `user_roles.client_id` limita lo que ve cada uno; "documentos del cliente" en el booking; hojas de cliente sincronizadas y `clientapi`), pero se trataron como "integraciones" de la Fase 6 y no como un perfil central. Corrección de rumbo:
- **Fundación ya (afecta a todos los módulos):** usuario externo ligado a su cliente + aislamiento por cliente en TODA consulta y acción (un cliente jamás ve ni toca datos de otro), con pruebas de aislamiento.
- **Fase "Portal de clientes"** (después de las tareas 6 y 7 de administración y antes de Operación aérea): menú y pantallas propias, carga de bookings/guías, **importación de Excel** (plantilla, vista previa, validación fila por fila, informe de errores, idempotencia por hash de fila, lotes que nunca se borran), seguimiento del estado de sus cargas y documentos.
- **Pendiente de definir con el usuario:** columnas del Excel actual, qué puede editar el cliente y hasta cuándo (corte), si un usuario puede pertenecer a varios clientes, si ve cargos/facturas, si se mantiene la sincronización con Google Sheets además del Excel.

### Acceso de clientes — fundación HECHA (2026-12-16) y decisiones del usuario
Decisiones: **el cliente solo puede subir información y consultarla**; **un usuario de cliente pertenece a UN solo cliente** y no ve nada fuera de su información; **Excel y Google Sheets conviven** (por ahora). El usuario aportará un Excel de ejemplo (2026-12-17).
Hecho (17 pruebas en `tests/Feature/AccesoClientesTest.php`):
- `usuarios.cliente_id` (inmutable tras crear), `roles.ambito` (interno/cliente, inmutable) y `permisos.externo`; un rol de cliente solo admite permisos externos; el ámbito del rol debe coincidir con el del usuario (modelo y pantallas).
- **Filtro global por cliente** (`LimitadoPorCliente`) en Booking, Guía, Recepción, Bulto, Vuelo, Cliente, contactos, direcciones y config aérea: listados, fichas, relaciones y conteos solo ven lo propio; un id ajeno da 404 (no 403) para no revelar que existe.
- El cliente hoy solo consulta (permisos `ver` externos), no entra a ninguna pantalla interna, no ve motivos internos del historial; el menú muestra la empresa.
Pendiente del portal (cuando llegue el Excel): permisos de **carga** (booking/guía/importación), importación con vista previa, validación y lotes, y la lista de vuelos disponibles para reservar (hoy el filtro oculta vuelos donde el cliente no tiene bookings).

### Impacto del relevamiento 2026-12-16 (ver `../wms/relevamiento/RELEVAMIENTO.md`)
Entran antes de Operación aérea: (1) **Documentos con versiones** por guía/vuelo/retiro (ccsp, 7512, hawb, do_tsa, import_awb, manifiesto, distribución); (2) **Pedidos de retiro** como entidad con sus documentos; (3) **Portal de cliente**: carga limitada a lo propio + importación de Excel (cuando llegue el ejemplo) + **API v1 de consulta con claves** (la referencia es solo GET); (4) **permisos por usuario** además de por rol (`ver cargos`); (5) mapear los 5 maestros de clientes de la referencia a `clientes`; (6) revisar la doble factura de GVM antes de migrar; (7) aclarar con el usuario dónde viven los datos de marítimo (Fase 5).

### Marítimo — decisión (2026-12-16)
El usuario aclaró que **marítimo es otro módulo, separado en otras tablas pero relacionadas**. Se modela como el aéreo: prefijo `maritimo_` (embarques, contenedores, conocimientos/BL, navieras, puertos, viajes), `cliente_id` hacia el maestro único `clientes`, mismos estados/auditoría/no-borrado, aislamiento por cliente (`LimitadoPorCliente`) y documentos compartidos. Maqueta visual: `public/maqueta-maritimo.html`; galería de renders: `public/render-front.html`. Las reglas y estados del circuito marítimo los define el usuario (la referencia no tiene datos marítimos).

## OBJETIVO RECTOR (aclarado por el usuario, 2026-12-17): replicar el 100 % de la información de Firebase
La estructura difiere a propósito (documental → relacional), pero **toda la información de la referencia debe quedar en MariaDB**. Esto define una fase propia, **"Migración de datos"**, con este método y criterio de éxito:
- **Doble aterrizaje:** (a) cada documento de Firebase se guarda íntegro (JSON + huella SHA-256 + colección + id) en una tabla de origen `migracion_documentos`; (b) un transformador lo reparte en las tablas relacionales. Así nada se pierde aunque un campo aún no tenga columna.
- **Mapa campo por campo** de las 173 colecciones (hoy 5 con mapa: `wms/relevamiento/equivalencia.mjs`; 20,8 % de los conceptos de esas 5 cubiertos).
- **Conciliación por colección:** mismos totales de documentos y mismas sumas/conteos de control (importes, pesos, estados); informe firmado por corrida. Meta: 100 %.
- **Idempotente y re-ejecutable** (id de origen guardado en cada fila: `origen_id`), con corrida de ensayo antes de la definitiva.
- **Requiere autorización del usuario antes de hacerse:** (1) bajar completas las colecciones hoy en muestra (≈ US$ 0,15); (2) migrar datos de personal/salarios (`hp_*`) y choferes con cifrado y permisos propios; (3) `_api_keys`: no se copian las claves, se regeneran; (4) reglas y datos de **marítimo**, que en Firebase no existen.
- Orden: maestros (clientes unificando los 5 orígenes) → aéreo operativo → documentos y archivos → facturación y cobranza → almacén y bodega → resto.

## Replica del esquema completo de la referencia (2026-12-18)
Generado por `node wms/migracion/generar_esquema.mjs` (solo lee `wms/relevamiento/perfil.json`; 0 lecturas a Firestore). Produce 53 migraciones `2026_12_18_*_replica_*` (tablas por modulo y claves foraneas al final), `wms/migracion/mapa_campos.json` (cada campo de Firebase -> su columna) e informe `wms/migracion/ESQUEMA_MIGRACION.md`.
- 170 colecciones -> 170 tablas principales + 115 hijas (arreglos de objetos). `_api_keys` no se replica (se regenera). Campos secretos omitidos (37).
- De las 10.348 rutas de campo del perfil, 10.398 entradas del mapa cubren todas (incl. agrupadores): ~4.250 en columna propia y ~6.100 dentro de columnas JSON (mapas dinamicos, arreglos de valores y anidados profundos). Falta: **importar los datos** (nada se importo aun) y normalizar a columnas los JSON de mayor uso.
- Las 5 colecciones ya modeladas (clientes, vuelos, bookings, recepciones, bultos) tienen ademas una tabla `*_firebase` con la copia completa de sus campos.
- Datos personales (`hp_*`, choferes) y salarios: tabla creada, **no se importa** sin autorizacion explicita del usuario.

## Núcleo aéreo: holds y documentos con versiones (2026-12-19)
- **Documentos con versiones** (`documentos`, genérico para cualquier elemento): subir de nuevo el mismo tipo crea la versión siguiente y la anterior pasa a "reemplazado"; nunca se borra. Archivos en disco privado, descarga autenticada que respeta el aislamiento por cliente. `app/Nucleo/Documentos/`.
- **Holds** (`aereo_holds`): carga retenida por la autoridad. Estados informado → foto tomada → (pendiente de instrucción) → completado (reabrir con motivo). Foto versionada, instrucción "volar en otro vuelo", liberación. El cliente solo ve lo suyo. Los estados eran una inferencia de la referencia: **secuencia confirmada por el usuario (2026-12-16)**.
- Convención nueva: las migraciones de módulos diseñados a mano se fechan antes del `2026_12_31` (donde van las claves foráneas generadas de la réplica); la colección de Firebase que un módulo reemplaza pasa a tabla `*_firebase` (`YA_MODELADAS` en `wms/migracion/generar_esquema.mjs`).
- Siguen en el núcleo aéreo: manifiestos y splits, pedidos de retiro, chofer/camión de la recepción, screening del booking.

## Carga de datos reales de la referencia a la base LOCAL (2026-12-19)
`node wms/migracion/importar_datos.mjs [--recargar] [colecciones...]` lee SOLO el cache local (`wms/datos/*.jsonl`, 0 lecturas a Firebase) y llena las tablas de replica de MariaDB. Resultado: **159 colecciones, 79.347 filas principales y 80.308 filas hijas; el conteo de cada tabla coincide con su colección (159/159)**. Ids de Firebase → ids nuevos por adelantado (las referencias se resuelven sin UPDATE; las que apuntan a documentos que ya no existen quedan NULL con su id original en la columna `*_id_origen`, p. ej. 55 bookings cuyo vuelo se borró en Firebase).
- **No se copian:** `hp_*` (personal y sueldos), `_api_keys`, y en cualquier colección (también dentro de JSON) las claves con chofer/driver/conductor (salvo horario y cola), patente, licencia, PIN, contraseñas, tokens y secretos. Verificado: ninguna columna de esas quedó con datos. Para incluirlos hace falta autorización explícita del usuario.
- Las colecciones muestreadas (`airfreight_physical_pieces`, `av_awb_logs`, `_sheet_sync_*`, `_deletion_log`: 3.000 de miles) se cargan tal cual están en el cache; completarlas requiere descargar de Firestore (~US$0,15, pendiente de OK).
- Quedan sin cargar en las tablas diseñadas a mano (`clientes`, `aereo_vuelos`, `aereo_bookings`, `aereo_guias`...): hoy las pantallas siguen mostrando solo datos de demostración; los datos reales viven en las tablas `*_firebase`/de replica. **Siguiente paso: conciliar** (pasar a las tablas diseñadas lo que corresponde, con las reglas de negocio y los defectos corregidos).
- `--recargar` solo vacía las tablas de replica de la base local de desarrollo.

## Base local con la copia COMPLETA de la referencia (2026-12-20)
Se descargaron (solo lectura, ~330.000 lecturas, ~US$0,2) las 5 colecciones que estaban muestreadas: `airfreight_physical_pieces` 260.011, `av_awb_logs` 36.015, `_sheet_sync_alerts` 21.443, `_sheet_sync_runs` 7.642 y `_deletion_log` 5.645. Con eso la base local replica **todo el cache de la referencia: 159 colecciones, 395.103 filas principales + 127.576 hijas, coincidencia 159/159** (`node wms/migracion/verificar_carga.mjs`). Cuatro columnas se ensancharon a TEXT (migracion `2026_12_20_000001`; 0 textos recortados). 3 fechas no se pudieron interpretar y quedaron vacias.
- Siguen excluidos a proposito: `hp_*` (personal y sueldos; ademas los `hp_empleados`, `hp_empleado_tarifa`, `hp_liquidaciones`, `hp_liquidacion_montos` ni se descargan), `_api_keys` y los datos del chofer, patentes, licencias, PIN y secretos.
- Respaldo de la base con los datos: `mcl/wms_mcl_con_datos_firebase_completo_2026-12-20.sql.gz` (106 MB, fuera de git). Restaurar: `gunzip -c <archivo> | mariadb wms_mcl`.
- Acceso a Firebase: `gcloud auth application-default login` con la cuenta **sistemasmcl@mincurllogistics.com** (la personal no tiene permisos) y marcando todos los permisos; la sesion caduca (reauth).

## Conciliación de datos reales hacia las tablas diseñadas (2026-12-16)
`php artisan conciliar:referencia [--ensayo]` (código en `app/Console/Conciliacion/`, un archivo por etapa) lee SOLO la base local (0 lecturas a Firebase) y llena las tablas que usan las pantallas. Cada fila guarda `origen_id` (migración `2026_12_21_000001`): repetirlo no duplica. Bitácoras `conciliacion_corridas` y `conciliacion_pendientes` (cada dato normalizado por una suposición o que no encajó, con su motivo). Una fila de auditoría `conciliar` por tabla.
- **Resultado:** 14 clientes, 746 vuelos (4 duplicados fusionados + 1 comodín `SIN-VUELO` para 55 bookings huérfanos), 1.148 bookings, 3.529 guías (3.320 de las líneas del booking + 209 creadas desde su recepción), 2.625 recepciones, 253.109 bultos y 93 holds. 7.485 pendientes.
- **Suposiciones documentadas (a confirmar):** origen siempre Miami (la referencia solo guarda destinos); fechas sin zona = hora de Miami, guardadas en UTC; guía propia = AWB del segundo tramo y `awb_origen` = el del primer tramo; estado del booking derivado de sus guías; guía despachada según su línea (no se infiere del vuelo, para no alterar la historia: 915 casos de #4 quedan visibles); aerolíneas irreconocibles (26 vuelos con direcciones u otros textos) van a "Por definir".
- **No enlazables (solo en la réplica):** 50 recepciones sin booking, 6.902 piezas (sin recepción o repetidas), 79 holds (68 con booking inexistente), 17 líneas AWB inválidas o repetidas. Los archivos (fotos, PDF) viven en Firebase Storage y no se descargaron.
- **Control de totales:** kilos de bultos 6.131.551 + 876.883 no enlazados = 7.008.434 vs 7.008.433 en MCL; kilos de guías = líneas del booking + guías desde recepción, salvo las 17 líneas pendientes.
- **Método de liquidación de MCL relevado:** `wms/LIQUIDACION_METODO_REFERENCIA.md` (insumo de la Fase 2). La producción de MCL la está cambiando soporte: el caché es una foto del 14/12 (5 colecciones del 15/12); se pide un refresco de solo lectura antes de la migración definitiva.

## Núcleo aéreo: órdenes de retiro (PU) (2026-12-16)
`aereo_retiros` + `aereo_retiro_lineas` (migración `2026_12_21_000002`, `RetirosSeeder`, `RetiroController`, 5 pruebas). Estados borrador → completo (reabrir con motivo) y cancelado (motivo, anula las líneas en cascada); líneas vigente → anulada. Número PU de la numeración atómica `retiro`, reubicada sobre el mayor histórico. Conciliadas las 226 órdenes y 814 líneas de MCL (`ConciliaRetiros`). Solo personal interno. **Datos del chofer (nombre, PIN, cola GPS) no se modelan ni se copian** hasta que el usuario autorice su tratamiento. Pendiente del núcleo: manifiestos y splits (control de bolsas), pedido de retiro del cliente dentro del booking, chofer y camión de la recepción, screening del booking.

## Módulo de Mantenimiento (pedido del usuario, 2026-12-16) — PENDIENTE
Módulo nuevo para un usuario/rol preferencial (`mantenimiento`) con herramientas por interfaz para corregir la plataforma sin desarrollador: editar guías, fechas, valores y pesos, re-subir documentación (nueva versión), corregir estados. **Toda corrección de plataforma se hace desde acá**, por un operador. Base ya existente: `ServicioCorrecciones` (motivo obligatorio, auditoría antes/después, puntos de no retorno editables, forzado de estado). A definir con el usuario: qué entidades y campos son corregibles, qué correcciones exigen doble aprobación, y qué pasa con lo ya facturado/liquidado. Reglas que no cambian: nada se borra (se cambia de estado), todo con motivo y auditoría, un usuario cliente nunca entra.

## Núcleo aéreo: manifiestos y splits (2026-12-16) — HECHO
Manifiestos de bolsas con versiones (importador Excel/CSV, archivo original como documento), splits de control por escaneo (ok / duplicado / no encontrado, retiro con motivo, cierre con faltantes, reapertura, informe imprimible). Conciliación: 37 de 42 manifiestos (4.739 bolsas), 31 de 36 splits, 1.754 lecturas; 5 manifiestos sin guía enlazable y sus splits quedan como pendientes. Supuesto a confirmar: formato del Excel real de MCL. Retiros ahora con aislamiento por cliente.

### Mantenimiento: regla de edición (decisión del usuario, 2026-12-16)
Las ediciones se permiten **solo hasta el punto de no retorno del estado** del elemento. Cuanto más avanzó en el circuito, menos campos se pueden tocar: por ejemplo, una guía que ya está en un manifiesto no admite editar peso ni volumen; si ya está en un vuelo, igual; y así con cada etapa (cerrado, despachado, facturado, liquidado). Implementación prevista: una matriz «entidad + estado → campos editables» (editable por administración, como los puntos de no retorno actuales de `ServicioCorrecciones`), validada en el servidor y no solo ocultando campos en pantalla. Todo con motivo y auditoría antes/después. Pendiente de definir con el usuario la matriz concreta por entidad y estado.

## Núcleo aéreo: pedido de retiro del cliente (2026-12-16) — HECHO
Tabla `aereo_pedidos_retiro` ligada al booking (aerolínea, lugar, listo desde, último día libre, contacto, notas, orden PU, documentos con versiones). Estados solicitado → procesado, cancelar/reabrir con motivo. 69 pedidos conciliados. Pendiente: descargar los adjuntos de Storage (con autorización y costo avisado).

## Cuenta corriente de clientes (pedido del usuario, 2026-12-16) — LIBRO, SALDOS Y EXPORTACIÓN HECHOS (18/12); recibos con imputación HECHOS (18/12); alertas programadas por mail HECHAS (18/12; requiere SMTP y cron); composición de saldo HECHA (18/12); queda solo configurar SMTP/cron para las alertas
Referencia funcional: la cta. cte. de HandywayCargo (captura del usuario, pantalla `latam_cta_ctes`): por cliente, saldo corrido, filtros por fechas y «todas», filas de factura/recibo/contrarrecibo/NC/ND con fecha, estación, tipo, número, detalle y saldo; el recibo lista las facturas que imputa y el monto (%); botones Composición de saldo, Saldo clientes, Resumen de pagos y Recibos.
**Verificado en MCL (caché 14/12): no existen recibos ni cobranza aérea** (`air_invoices.paid_at` vacío en 659/659; `invoices` 0/106; solo `ws_invoices` 17/79 con `paid_at`; 1 sola nota de crédito). Es un módulo NUEVO, no una réplica. Diseño propuesto: libro único por cliente y moneda (factura, recibo, contrarrecibo, NC, ND) con saldo corrido; recibo imputable a varias facturas con pagos parciales; composición de saldo por antigüedad y vencidos; saldo de todos los clientes; resumen de pagos; exportación a Excel; nada se borra (una factura se anula con nota de crédito). Reglas a validar con el usuario: moneda (USD), condiciones de pago por cliente, pagos a cuenta sin imputar, intereses.

## Núcleo aéreo: screening del booking (2026-12-16) — HECHO
Tabla `aereo_screenings` (un registro por booking): estado automático pendiente → parcial → completo, piezas total/verificadas, detalle de la revisión y certificado con versiones. 637 conciliados. Pendiente: detalle pieza por pieza y K9 (MCL no lo tiene como datos).

## Núcleo aéreo: empresas de transporte (2026-12-16) — HECHO
Maestro `empresas_transporte` (69, normalizado para no duplicar «GEO&P»/«GEO & P»), enlazado a recepciones (2.417) y retiros (222); selector en la recepción. El chofer, su documento y su patente NO se modelan (regla de datos personales; el usuario no los autorizó). El nombre de la empresa se extrajo de la caché local (0 lecturas) a `storage/app/conciliacion/` (ignorado por git).

## Tarifario (2026-12-16) — HECHO (la liquidación previa sigue)
`tarifa_conceptos` (32), `tarifas_cliente` (45, con vigencia por fechas y unicidad de la vigente garantizada por la base), `clientes_facturacion` (14). Servicio `ServicioTarifario` (cambiar con versión / vigente por fecha y aerolínea). Decisiones tomadas como supuestos (a confirmar con las 10 preguntas de `wms/LIQUIDACION_METODO_REFERENCIA.md` §6.3): tarifa con vigencia versionada (P2), base de peso por cliente con «cobrable» por defecto (P3), unicidad por cliente+concepto+aerolínea (P4). Siguiente: liquidación previa = cargos al despachar (P1, P5, P6, P7, P9, P10 siguen abiertas).

## Tarifario (2026-12-16) — HECHO (la liquidación previa sigue)
`tarifa_conceptos` (32), `tarifas_cliente` (45, con vigencia por fechas y unicidad de la vigente garantizada por la base), `clientes_facturacion` (14). Servicio `ServicioTarifario` (cambiar con versión / vigente por fecha y aerolínea). Decisiones tomadas como supuestos (a confirmar con las 10 preguntas de `wms/LIQUIDACION_METODO_REFERENCIA.md` §6.3): tarifa con vigencia versionada (P2), base de peso por cliente con «cobrable» por defecto (P3), unicidad por cliente+concepto+aerolínea (P4). Siguiente: liquidación previa = cargos al despachar (P1, P5, P6, P7, P9, P10 siguen abiertas).

## Cargos / liquidación previa (2026-12-16) — v1 HECHA
`aereo_cargos` (un cargo activo por guía+concepto, `es_activo`), `ServicioCargos` (gancho en `Guia::despachar`; `deshacerDespacho` descarta los pendientes con motivo), pantalla «Cargos». Supuestos: solo `por_kg` y `por_awb` se calculan solos; `airfreight` excluido; monto = max(cantidad×tarifa, mínimo). **Validación contra `fact_cargos`: NO coincide** (Express Line simulado 3,18 M vs real 0,71 M; IVI 115 k vs 158 k; Merflex 378 k vs 445 k): MCL elige los conceptos por tipo de carga (LOOSE/BUP/all-in) y por booking, y cobra pallets/ULD. Siguiente paso: regla por tipo de carga + cantidades de pallet/ULD, y repetir la validación. La factura vuelo+cliente queda para facturación.

## Mantenimiento (2026-12-16) — v1 HECHA
Rol `mantenimiento` + pantalla `/mantenimiento` (buscador de guía por AWB o booking, matriz «qué se edita y hasta cuándo» generada de los puntos de no retorno activos, libro de las últimas correcciones). Sobre el motor `ServicioCorrecciones` ya existente. Reglas por campo sembradas (supuestos editables en Administración > Puntos de no retorno): pesos y piezas bloqueados con guía armada, vuelo en proceso o manifiesto vigente; mercancía peligrosa/baterías bloqueadas con guía armada. Falta: definiciones de más entidades (vuelo, recepción, retiro, hold, pedido de retiro, screening, cargo) y re-subida de documentos desde la pantalla.

## DECISIÓN DEL USUARIO (2026-12-16): Portal de clientes SIN importación de Excel propia
No se hará la importación de XLS del cliente. Cada cliente ingresa con su login (perfil cliente) y carga la información en su cuenta, **individual o masiva** (masiva = varias filas/guías en una pantalla de carga dentro de su cuenta, no un circuito de archivos aparte). Reemplaza lo anotado arriba sobre «importación de Excel» del portal; ya no se espera el Excel de ejemplo.

## Operación aérea 1/3 — Armado de ULD (2026-12-16) HECHO
`aereo_uld_tipos`, `aereo_ulds`, `aereo_uld_guias` (+ `ConciliaUlds`: 16 tipos, 3.686 ULD, 4.625 guías; pendientes 22 ULD y 89 AWB). Siguen: Delivery Order + tracking del camión, K9 / plan diario y devolución de ULD.

## Operación aérea 2/3 — Orden de entrega (DO) y seguimiento del camión (2026-12-16) HECHO
`aereo_ordenes_entrega`, `aereo_orden_entrega_guias`, `aereo_orden_entrega_ulds`, `aereo_entregas_seguimiento` (+ `ConciliaOrdenesEntrega`: 1.135 DO, 2.990 guías, 3.280 ULD, 1.096 seguimientos; pendientes 12 DO repetidas, 740 seguimientos sin DO). Sin chofer ni GPS. Sigue: K9 / plan diario y devolución de ULD.

## Operación aérea 3/3 — Servicio K9 (2026-12-16) HECHO (plan y facturas)
`aereo_k9_dias`, `aereo_k9_bloques`, `aereo_k9_facturas`, `aereo_k9_factura_lineas` (+ `ConciliaK9`: 105 días, 241 franjas, 6 facturas, 230 líneas, sin pendientes). Faltan mails al proveedor, lectura con IA y reclamos. Sigue: devolución de ULD.

## Operación aérea — cierre (2026-12-16): devolución de ULD HECHA
`aereo_uld_devoluciones` + `aereo_uld_devolucion_ulds` (+ `ConciliaUldDevoluciones`: 185 devoluciones, 1.797 ULD). **El punto 4 (operación aérea) queda completo**: ULD, DO + seguimiento, K9, devolución. Siguen almacén (pto 5) y marítimo (pto 6).

## Almacén 1/3 — Recibos de almacén (WR) (2026-12-16) HECHO
Módulo `app/Modulos/Almacen`, tablas `alm_recibos`, `alm_recibo_lineas`, `alm_recibo_sku_lineas` (prefijo alm_: las almacen_* son el volcado). `ConciliaAlmacenRecibos` (497 recibos, 1.703 líneas, 797 SKU; líneas desde `storage/app/conciliacion/almacen_lineas.json`, preparado del cache local porque el volcado perdió el recibo padre). Hallazgo: las fotos de WR están en la carpeta Storage `seafreight/`: el módulo "seafreight" de MCL es este almacén/contenedores. Siguen: despachos en contenedor, checklist documental, alertas de almacenaje.

## Almacén 2/3 — Despachos en contenedor (2026-12-16) HECHO
Tablas `alm_despachos`, `alm_despacho_recibos`, `alm_despacho_piezas`; modelo `Despacho` (reservar/salir/cancelar con recibos en transacción), `DespachoController`, permisos `almacen.despachos.{ver,crear,operar}`. `ConciliaAlmacenDespachos`: 84 despachos, 332 vínculos, 316 piezas (pendientes: 19 bookings repetidos, 146 piezas; las piezas del volcado apuntan al id numérico de la réplica). Sin datos del chofer ni patente. Siguen: checklist documental, alertas de almacenaje, facturación de almacén (al final).

## Almacén 3/3 — Checklist documental (2026-12-17) HECHO
Tablas `alm_documento_tipos`, `alm_documentos`, `alm_documento_controles` (estado pendiente/presente/no_aplica por tipo), `alm_documento_archivos`, `alm_documento_comentarios`, `alm_documento_historial`. `ConciliaAlmacenDocumentos`: 810 checklists (213 archivados), 5.670 controles, 3.397 archivos (sin descargar de Storage), 538 comentarios, 3.340 historial. Permisos `almacen.documentos.{ver,operar,archivar}`. Pendiente de Almacén: alertas de almacenaje (derivadas, baja prioridad), servicios de bodega (`bodega_*`) y facturación de almacén (al final).

## Motor de cargos completo (2026-12-17) — HECHO
Reglas por tipo de carga (`aereo_guias.tipo_carga`), líneas compuestas por `agrupa_en`/`precedencia`, pallets por piezas/peso, clientes híbridos Avianca, flete aéreo (`aereo_flete_tarifas*`, `ServicioFlete`), ajustes/exoneración/manual/recuperación (`ServicioAjustesCargos`), 5.871 cargos históricos conciliados. Validación `php artisan cargos:validar --desde=2026-10-16`: 98,7 % de guías y 99,6 % de líneas exactas. **Sin confirmar (no inventado):** precios previos al 16/10/2026, recálculo al cierre de vuelo, pallets IVI/Rock It, flete en ULD compartido, 2 líneas PICK UP de Express Line que producción no emitió.

## Mantenimiento ampliado (2026-12-17) — HECHO
Correcciones controladas de vuelo, recepción, retiro, pedido de retiro y hold (`app/Modulos/Aereo/Correcciones/Definicion*`), con puntos de no retorno por estado (supuestos editables), permisos `*.corregir`/`*.forzar_estado` y re-subida de documentos como versión nueva (`ServicioCorrecciones::reemplazarDocumento`, libro `documento:<tipo>`). Fuera por ahora: screening (sus campos son contadores derivados del circuito) y manifiesto (se regenera, no se edita).

## Portal de clientes (2026-12-17) — HECHO (sin API ni Excel)
Módulo `app/Modulos/Portal`: «Mi carga» (`routes/portal.php`): crear booking propio (el cliente lo fija el sistema; vuelos disponibles sin el filtro por cliente), guía individual y carga masiva pegada (`ServicioCargaCliente`, todo o nada, hasta 500 líneas, coma decimal y tabulación). Permisos externos `portal.bookings.crear`, `portal.guias.crear`, `portal.guias.masivo` (`PortalClientesSeeder`). Producción: 411 de 1.148 bookings los crearon clientes; no se pudo demostrar qué edita el cliente después, por eso solo crea (no edita). Pruebas: `PortalClientesTest`. Pendiente: documentos subidos por el cliente (ccsp, 7512…) y la API v1 de consulta (a pedido, más adelante).

## Almacén: alertas de almacenaje (2026-12-17) — registro HECHO, envío pendiente
`alm_alerta_reglas` (2: general + Sodimac), `alm_alertas` (109, una por recibo), `alm_alerta_corridas` (3), pantalla `almacen.alertas.index`, reglas editables (`almacen.alertas.configurar`). **Sin confirmar:** desde qué fecha cuenta MCL los días (no es el alta del recibo) y el envío por correo (integraciones). Hallazgo: `inventory_documents` guarda archivos bajo `seafreight/…`, es decir que el «seafreight» de los permisos de MCL es este mismo circuito de almacén/contenedores (no un módulo aparte con datos propios).

## Almacén: servicios de bodega (2026-12-17) — HECHO (facturación al final)
`alm_servicio_ordenes` (98), `alm_servicio_items` (133), `alm_servicio_awbs` (34), `alm_servicio_inspecciones` (18), `alm_servicio_documentos` (62), `alm_servicio_entregas` (22). Circuito solicitada → ingresada → recibida → en proceso → completada → facturada; anulada con motivo. Numeración `servicio_entrega` (WS-DO-NNNNN) y SO diario. Sin copiar chofer/receptor/PIN/patente/fotos/GPS. **Pendiente:** 5 inspecciones y 12 entregas sin orden en el volcado; `bodega_ordenes_wr_servicios` (18) y `_transport_servicios` (7) (vínculo con tarifas) y los cargos/facturas de bodega (176/79) y tarifario de bodega (23) se hacen con la facturación global. Con esto Almacén queda completo salvo su facturación.

## Avance 2026-12-17 — tarifario y liquidación de almacén/bodega, Avianca/Tampa y KPI
Hecho: tarifario y precios por cliente, cargos automáticos (recibo: Unloading y Bonded; despacho: Export Docs, Loading por tamaño, Drayage), mínimo de bodega, liquidaciones (borrador→emitida→pagada en bodega→anulada con motivo; al anular los cargos vuelven a pendiente). Avianca/Tampa (handling por kg de pallets) y tableros KPI. Validado: almacén 94,16 %, Avianca 97,84 %, bodega (mínimo) 79 %.
Sin confirmar, no inventado: In/Out vs Unloading con lógica "max", almacenaje por día-pallet, recargo por parada extra, escalonados de Avianca, metas KPI. Facturación legal: solo con la conexión a una entidad fiscal (decisión del usuario). Pendiente de decisión: clientes con razón social ausentes de `clientes` (4 cargos de almacén y 5 de bodega).

## Avance 2026-12-17 (2) — transporte, usuarios y clientes de cargos
Transporte (`trp_*`, módulo `app/Modulos/Transporte`): 3 proveedores con 22 alias, 3 tarifas con 28 valores, cola de choferes 1.398 (sin nombre ni patente ni GPS), llegadas 87, facturas 60 con 597 líneas (total USD 189.212,91 = referencia). Usuarios: 73 de MCL → 47 activos (admin, gerente, cliente con su cliente) y 26 bloqueados sin rol (super_agent, av_viewer, accounting, agent, vendor_admin, distribuidor: sin equivalente confirmado); `usuarios_referencia` guarda el rol original. Clientes: se crean los de razón social que solo aparecen en cargos.
Bloqueado: descarga de Storage — gcloud pide volver a iniciar sesión (`gcloud auth login` y `gcloud auth application-default login`, interactivo; solo lo puede hacer el usuario).
