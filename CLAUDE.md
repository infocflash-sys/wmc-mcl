# WMS MCL — plataforma propia de carga (aéreo, almacén, marítimo)

Réplica **funcional** (no de código ni de datos) de la plataforma de referencia WMS MCL (Firebase), con stack y reglas propios, **respetando su circuito pero corrigiendo sus defectos**.
Análisis de la plataforma de referencia (solo lectura): `../wms/MODULOS.md`, `../wms/RELACIONES.md`, `../wms/ESTADOS_ANULACIONES_PENDIENTES.md` y sobre todo **`../wms/CIRCUITO_ESTADOS_Y_REPLICA.md`** (circuito de estados, 18 defectos a corregir, reglas que se conservan).
Plan por fases: `docs/PLAN_FASES.md`.

## Reglas del proyecto (no negociables, pedido del usuario 2026-12-14)
1. **Evolutivo.** Todo cambio de estructura va en una migración nueva (nunca se edita una migración ya aplicada). Cada módulo vive en `app/Modulos/<Modulo>/` con sus modelos, controladores y rutas; lo compartido está en `app/Nucleo/`. Agregar un módulo no debe tocar el código de los existentes. Después de la base vienen facturación, recibos, notas de crédito, integraciones y tarifarios de clientes: la base debe soportarlos sin rehacerse.
2. **Código comentado.** Todo archivo, clase, método no trivial y migración lleva comentarios en español que explican el *por qué* y las reglas de negocio.
3. **Base relacional ordenada.** Una tabla por concepto, nombres en español y en plural que dicen lo que contienen (`usuarios`, `usuario_rol`, `auditoria_movimientos`). Claves foráneas reales (`<tabla_singular>_id`). Nada de listas/JSON anidados donde corresponde una tabla. Dinero en `DECIMAL` con su moneda; fechas en UTC.
4. **NUNCA SE BORRA UN ELEMENTO: SE CAMBIA DE ESTADO.** Toda tabla de negocio lleva `estado_id` → `estados` (catálogo por `entidad`). Los modelos usan los rasgos `SinBorrado` y `Auditable`. Las migraciones aplican `ProteccionSinBorrado::aplicar('tabla')` (triggers de MariaDB que rechazan DELETE incluso por SQL directo; TRUNCATE/DROP no disparan triggers, así que en producción la app usa un usuario SIN privilegio DROP). Quitar una relación (usuario↔rol, rol↔permiso) = pasar su fila a estado `inactivo`. No crear rutas ni botones de "eliminar".
5. **Auditoría completa:** todo movimiento queda en `auditoria_movimientos` (quién, qué, cuándo, IP, antes/después, motivo), inmutable (modelo + triggers). Cambios de estado desde pantalla exigen motivo. Nunca se guardan claves ni hashes.
6. **Roles, admin y permisos por módulo** (`modulo.recurso.accion`, middleware `permiso:`).
7. **Front en HTML** (vistas Blade renderizadas en el servidor, CSS propio); sin frameworks de JavaScript.
8. **Composer es obligatorio** (gestor de dependencias de Laravel/PHP); corre dentro del contenedor.
9. **Flujo de trabajo (pedido 2026-12-14):** proyecto largo → **un commit (y push) al terminar cada tarea** y actualizar la memoria de Claude (`MEMORY.md` + archivo del proyecto). Antes de cerrar una tarea, las pruebas deben pasar.
10. **Seguimiento visible (pedido 2026-12-16):** al cerrar cada tarea se actualiza `docs/seguimiento_plataforma.html` (fila del módulo: MCL actual vs plataforma nueva vs mejora o corrección, y una línea en la bitácora). Incluye todo lo nuevo, también login, auditoría y seguridad.
11. **La producción de MCL cambia (aviso del usuario 2026-12-16):** un equipo de soporte la está actualizando. El caché `wms/datos` es una foto fechada (14/12; 5 colecciones del 15/12). Antes de la migración definitiva se pide un refresco de solo lectura (costo calculado y avisado); la conciliación es idempotente (`origen_id`). Las reglas relevadas de MCL se anotan con su fecha.

## Stack y entorno local (Docker)
- Laravel **13** (exige PHP ≥ 8.3), PHP 8.4 en contenedor, **MariaDB 11.4 LTS** (decisión del usuario 2026-12-14; se evaluó PostgreSQL 17 y se volvió a MariaDB). Vistas Blade en HTML, sin frameworks JS.
- Levantar: `docker compose up -d` → app en <http://localhost:8001>, MariaDB en el host `127.0.0.1:3317` (usuario/clave/base en `.env`).
- Primera vez: `cp .env.example .env`, completar las claves de `.env` (nunca se versiona), `docker compose exec app php artisan key:generate`, `docker compose exec app php artisan migrate --seed` (el seeder muestra UNA vez la clave de `admin@wmsmcl.local`).
- Pruebas: `docker compose exec app php artisan test` (usan la base `wms_mcl_test`, separada). Las pruebas que provocan errores SQL a propósito usan `$this->intentarSql(...)` (SAVEPOINT).
- Git Bash convierte rutas tipo `/app`: anteponer `MSYS_NO_PATHCONV=1` en comandos `docker run`.
- PHP local: XAMPP 8.4.28 instalado en `C:\xampp` (PHP 8.4.28, Composer 2.10). Se corrigió `php.ini` (rutas absolutas `C:\xampp\...`, intl y zip activos; copia en `php.ini.bak-antes-de-extension_dir`). El proyecto no depende de él: corre en Docker.

## Estructura
```
app/Nucleo/           lo compartido: Estados (catálogo), Auditoria (servicio + modelo), Concerns (SinBorrado, Auditable), Base (ProteccionSinBorrado)
app/Modulos/<X>/      un módulo por carpeta (hoy: Administracion; luego Maestros, Aereo, Almacen, Maritimo)
database/migrations/  una migración por cambio; las tablas nuevas se protegen con ProteccionSinBorrado
database/seeders/     idempotentes (firstOrCreate), nunca borran
tests/Feature/        pruebas de las reglas (no-borrado, auditoría, permisos, login)
```

## Cómo agregar un módulo nuevo (receta)
1. Estados de sus entidades → seeder propio (`Estado::firstOrCreate(['entidad'=>..., 'codigo'=>...])`).
2. Migraciones con `estado_id` en cada tabla + `ProteccionSinBorrado::aplicar(...)`.
3. Modelos con `use Auditable, SinBorrado;` y `$entidadEstados`.
4. Permisos `modulo.recurso.accion` en su seeder, y rutas con `->middleware('permiso:...')`.
5. Pruebas de la regla de no-borrado y de auditoría para sus tablas nuevas.

## Convenciones y avisos
- Roles base: administrador, gerente, operador, cliente (tomados de la plataforma de referencia).
- La tabla `sessions` es del framework (transitoria) y es la única excepción a la regla de no-borrado.
- Los datos de la plataforma de referencia **no se copian** en esta etapa (tienen salarios y datos de choferes). Datos de prueba por seeders.
- Correo de usuario: único sin distinguir mayúsculas (colación `utf8mb4_unicode_ci`), guardado en minúsculas.

## Diseño visual (gustos del usuario, 2026-12-16)
La parte gráfica es muy importante. Fondo con **foto HD acorde al tema (carga aérea), difuminada** (`public/img/fondo-carga-aerea.jpg`, C-17 de la USAF, dominio público; alternativa civil `fondo-carga-aerea-beluga.jpg`), con capa clara encima; tarjetas/tablas blancas opacas y títulos sobre "cristal" translúcido para no depender de la foto. Contrastes medidos (WCAG AA mínimo) en `public/guia-estilo.html`. Antes de dar una pantalla por terminada, mirar su captura y mostrársela al usuario. Detalle en la memoria `feedback_diseno_ui_fondo.md`.

## Acceso de clientes externos (2026-12-16)
Un usuario con `cliente_id` pertenece a UN solo cliente (no cambia) y solo ve/sube la información de ese cliente; solo admite roles de `ambito` cliente, y esos roles solo permisos `externo`. El aislamiento es un filtro global de Eloquent (`App\Nucleo\Concerns\LimitadoPorCliente`): **todo modelo nuevo con datos de un cliente debe usar ese rasgo e implementar `restringirACliente()`**, y su prueba de aislamiento va en `tests/Feature/AccesoClientesTest.php`. Detalle y pendientes del portal en `docs/PLAN_FASES.md`.

## Reglas de desarrollo que la suite hace cumplir (`tests/Feature/EstructuraCodigoTest.php`, 2026-12-17)
Pedido del usuario: código ordenado, comentado y repartido por función, no en pocos archivos enormes. Si se incumple, **la suite falla**:
1. Todo archivo PHP lleva comentario de cabecera (para qué sirve, en español, para personas).
2. Todo método no trivial (4 o más líneas) lleva su comentario justo encima: qué hace y la regla de negocio si la hay.
3. **Ningún archivo supera 300 líneas** (PHP, vistas, JS, CSS): se separa por función con nombre propio. Rutas: un archivo por módulo/función (`routes/acceso.php`, `nucleo.php`, `administracion.php`, `maestros.php`, `aereo.php`…; `web.php` es solo el índice). JS y CSS: un archivo por función y un índice (`css/wms.css` importa los demás).
4. Cada vista, hoja de estilos y script empieza con su comentario.
5. Toda tabla de acción lleva `creado_por_id`, `actualizado_por_id`, `created_at`, `updated_at` (`CoberturaAuditoriaTest`); todo modelo usa `Auditable` salvo las bitácoras.
Al agregar un módulo: sus propias carpetas (`app/Modulos/<X>`), su archivo de rutas, sus migraciones (una por tarea) y sus pruebas.
