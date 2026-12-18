# WMS MCL — Ficha técnica (resumen)

Plataforma propia de carga (aéreo, almacén, transporte, Avianca/Tampa, cuenta corriente), réplica funcional de la plataforma de referencia WMS MCL (Firebase). Cifras al 18/12/2026.

## Stack y versiones
| Capa | Tecnología | Versión |
|---|---|---|
| Lenguaje backend | PHP | 8.4.28 |
| Framework | Laravel | 13.46 |
| Base de datos | MariaDB (relacional, InnoDB) | 11.4.14 LTS |
| Front | Vistas Blade (HTML del lado del servidor) + CSS y JS propios, **sin frameworks JS** | — |
| Contenedores | Docker Compose (servicios `app` y `db`) | — |
| Pruebas | PHPUnit | 12.5 |
| Dependencias PHP clave | `openspout/openspout` 5.16 (Excel), `dompdf/dompdf` 3.1 (PDF), `laravel/tinker`, `laravel/pail`, `laravel/pint` | vía Composer |
| Gestor de dependencias | Composer 2 (obligatorio, corre dentro del contenedor) | — |
| Tipografías | Inter y Manrope (OFL), servidas desde `/fonts`, sin pedidos a terceros | — |

Nota: `package.json` trae Vite/Tailwind por la plantilla de Laravel, pero la interfaz **no depende de ellos** (CSS y JS planos en `public/`).

## Entorno local
- App: <http://localhost:8001> (servidor de Laravel en el contenedor, puerto interno 8000).
- MariaDB: `127.0.0.1:3317` (usuario, clave y base en `.env`, nunca versionado). Base de pruebas separada: `wms_mcl_test`.
- Primera vez: `cp .env.example .env` → completar claves → `php artisan key:generate` → `php artisan migrate --seed`.
- Pruebas: `docker compose exec app php artisan test` (la primera corrida migra la base de pruebas: varios minutos).
- Tareas programadas: `routes/console.php` agenda `alertas:enviar` cada 15 min; en producción requiere el cron `php artisan schedule:run` cada minuto.
- Correo: `MAIL_MAILER=log` en desarrollo; para enviar de verdad configurar SMTP en `.env`.
- Repositorio propio: <https://github.com/infocflash-sys/wmc-mcl> (rama `master`), un commit por tarea.

## Tamaño actual
| Concepto | Cantidad |
|---|---|
| Tablas en la base (incluye las del framework) | 414 |
| Migraciones | 108 |
| Archivos PHP en `app/` | 290 |
| Modelos | 110 |
| Controladores | 69 |
| Vistas Blade | 119 |
| Archivos de rutas | 17 |
| Seeders | 36 |
| Archivos de pruebas | 49 (≈ 5.450 líneas) |
| Permisos / estados / roles | 197 / 274 / 5 |
| JS / CSS en `public/` | 5 / 17 archivos |

## Estructura del proyecto
```
app/Nucleo/            Compartido: Estados (catálogo), Auditoria, Acceso (permisos), Concerns (SinBorrado, Auditable, LimitadoPorCliente),
                       Base (protecciones de BD), Correcciones, Documentos, Configuracion, Reglas, Seguridad, Excepciones
app/Modulos/<X>/       Un módulo por carpeta (modelos, controladores, servicios, correos):
                       Administracion · Maestros · Aereo · Almacen · Transporte · Avianca · Kpi · Mantenimiento · Portal (clientes) · CuentaCorriente
app/Console/           Comandos: conciliación contra la referencia, validaciones, alertas de saldo
database/migrations/   Una migración por cambio (evolutivo; nunca se edita una ya aplicada)
database/seeders/      Idempotentes (firstOrCreate), nunca borran
resources/views/       Blade por módulo; layouts/app.blade.php = plantilla con menú lateral por permisos
routes/                Un archivo por módulo/función; web.php es solo el índice
public/css, public/js  CSS (wms.css = índice) y JS planos, un archivo por función
tests/Feature/         Pruebas de reglas de negocio, seguridad, auditoría y estructura
docs/                  Plan por fases, defectos y correcciones, seguridad, estructura de BD, seguimiento (HTML)
```

## Módulos funcionales
Maestros (clientes, aerolíneas, aeropuertos, empresas de transporte) · Carga aérea (vuelos, bookings, guías AWB, recepciones, holds, retiros, manifiestos, splits, pedidos de retiro, ULD, K9, órdenes de entrega, tarifario, cargos, liquidaciones) · Almacén (recibos, despachos en contenedor, servicios de bodega, tarifario, cargos, liquidaciones, alertas de almacenaje, checklist documental) · Transporte (cola de choferes, llegadas, facturas de proveedores, tarifas, KPI) · Avianca/Tampa (vuelos de handling, liquidaciones, tarifas) · Cuenta corriente (libro por cliente, saldos, recibos de cobranza con imputación, exportación Excel/PDF, alertas de saldo por mail) · KPI y costos · Mantenimiento (correcciones controladas por puntos de no retorno) · Portal de clientes (acceso externo aislado) · Administración (usuarios, roles, estados, numeraciones, parámetros, auditoría, cola de integraciones).

## Reglas de diseño que el código hace cumplir
1. **Nunca se borra: se cambia de estado.** Toda tabla de negocio lleva `estado_id` → catálogo `estados` (por entidad); triggers de MariaDB rechazan `DELETE` incluso por SQL directo (`ProteccionSinBorrado`) y validan las transiciones (`ProteccionTransiciones`). No hay rutas ni botones de eliminar.
2. **Auditoría completa e inmutable** (`auditoria_movimientos`): quién, qué, cuándo, IP, antes/después y motivo; nunca se guardan claves.
3. **Permisos por módulo** `modulo.recurso.accion` (middleware `permiso:`); roles base: administrador, gerente, operador, cliente (+ mantenimiento).
4. **Aislamiento por cliente** para usuarios externos (filtro global de Eloquent `LimitadoPorCliente`).
5. **Base relacional ordenada**: una tabla por concepto, nombres en español y plural, claves foráneas reales, dinero en `DECIMAL` con moneda, fechas en UTC.
6. **Evolutivo**: cada cambio de estructura en una migración nueva; agregar un módulo no toca los existentes.
7. **Código comentado y ordenado (la suite falla si se incumple):** cabecera en cada archivo, comentario sobre cada método de 4+ líneas, máximo 300 líneas por archivo (PHP, vistas, JS, CSS).
8. **Conciliación idempotente** con la plataforma de referencia (`php artisan conciliar:referencia`, por `origen_id`). La plataforma de referencia es **solo lectura**; todo lo construido vive en MariaDB.

## Seguridad
Detalle en `docs/SEGURIDAD.md`. Resumen: límites de intentos por correo+IP y por IP, captcha propio y honeypot en el acceso, bloqueo de cuenta tras 10 fallos, política de claves fuertes y clave temporal obligatoria de cambiar, recuperación con enlace de un solo uso (solo se guarda el hash del token), cabeceras CSP/anti-clickjacking/HSTS (sin scripts en línea: todo el JS es de archivos propios), sesión regenerada al ingresar y auditoría de cada evento de acceso. Segundo factor TOTP obligatorio para administradores y gerentes (hecho 18/12; librería bacon/bacon-qr-code para el QR). En producción: HTTPS, usuario de BD sin `DROP`/`TRUNCATE` y secretos solo en `.env`.

## Funciones transversales de la interfaz
Fondo HD desenfocado de carga aérea · buscador del menú (`/`) · menú de usuario · botón **Volver** y botón para **ocultar el menú lateral** (se recuerda) · rueda de espera "Actualizando Datos... Espere por Favor" en cada proceso · exportaciones Excel y PDF.

## Idioma (español / inglés)
Banderas de Argentina y EEUU en la barra superior (y en el acceso). El cambio se recuerda en sesión y cookie. La interfaz se escribe en español y, con inglés activo, `FijarIdioma` (middleware) pasa cada respuesta HTML por `TraductorHtml` usando el diccionario `lang/en.json` (≈1.900 textos: vistas, mensajes y catálogos). Mantenimiento: `php artisan idioma:extraer` agrega los textos nuevos con traducción vacía y la prueba `IdiomaTest` falla si quedan sin traducir. Los datos de personas (clientes, referencias) no se traducen; las exportaciones Excel/PDF y los formatos de número y fecha siguen en el formato local.

## Documentos relacionados
`CLAUDE.md` (reglas del proyecto) · `docs/PLAN_FASES.md` · `docs/seguimiento_plataforma.html` · `docs/DEFECTOS_Y_CORRECCIONES.md` · `docs/ESTRUCTURA_DB.md` · `docs/SEGURIDAD.md` · `docs/PRUEBA_CARGA.md`.
