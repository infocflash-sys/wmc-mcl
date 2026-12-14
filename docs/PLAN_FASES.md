# WMS MCL (propio) — plan por fases

Base de análisis: `../../wms/CIRCUITO_ESTADOS_Y_REPLICA.md` (circuito, 18 defectos a corregir, reglas que se conservan) y `../../wms/MODULOS.md`.
Reglas: ver `../CLAUDE.md`. Principio: respetar el circuito de la plataforma de referencia, pero con **máquinas de estado explícitas**, integridad referencial y eventos auditados.

| Fase | Contenido | Estado |
|---|---|---|
| **0 — Fundación** | Laravel 13 + MariaDB 11.4 en Docker, usuarios, login (límite de intentos), roles y permisos por módulo, catálogo de estados, auditoría inmutable, protección "nunca se borra" a nivel de base. | **Hecha (2026-12-14)**, 26 pruebas OK |
| **1 — Maestros + Aéreo núcleo** | Transiciones de estado definidas en datos (`estado_transiciones`) + historial de estados. Maestros: clientes, aerolíneas, aeropuertos. Aéreo: vuelos, bookings, guías (AWB, 2 tramos), recepción documental/física, bultos. Estados explícitos (§3 del documento de circuito). | En curso: **hecho** máquina de estados + historial y Maestros (clientes, aerolíneas, aeropuertos; 33 pruebas OK); **sigue** Aéreo núcleo (vuelos, bookings, guías, recepciones, bultos) |
| **2 — Facturación** | Tarifario versionado por cliente, cargos automáticos al cerrar el vuelo (unicidad `unidad+concepto+versión`), facturas por vuelo+cliente, notas de crédito, recibos e imputaciones (cobranza), tablero de pendientes. | Pendiente |
| **3 — Operación aérea** | ULD (cierre obligatorio), screening y K9 con cola de resolución, holds con SLA, DO y tracking del camión (6 hitos con GPS/foto). | Pendiente |
| **4 — Almacén** | Recibos de almacén (WR), despachos en contenedor, servicios de bodega, un solo pipeline cargo→factura. | Pendiente |
| **5 — Marítimo** | No existe en la plataforma de referencia: se diseña con las reglas de la operación (pendiente de requisitos). | Pendiente de requisitos |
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
