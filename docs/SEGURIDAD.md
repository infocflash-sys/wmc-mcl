# Seguridad de acceso — WMS MCL

Capas activas (cada una se prueba en `tests/Feature/SeguridadAccesoTest.php` y `UsuariosCompletosTest.php`). Los valores se ajustan con variables `SEGURIDAD_*` (ver `config/seguridad.php`); los defaults son los de producción.

| Capa | Qué hace | Dónde |
|---|---|---|
| Límite por correo+IP | 5 fallos por minuto frenan ese par | `AutenticacionController` |
| Límite por IP | 20 POST/min a login y recuperación; 30/min al captcha | `routes/web.php` (`throttle`) |
| Captcha propio | Desde el 3.er fallo (15 min) por IP: imagen SVG de 5 dígitos en trazos (sin `<text>`), un solo uso, vence a los 5 min, se resuelve **antes** de mirar la clave | `Nucleo/Seguridad/Captcha.php` |
| Honeypot | Campo oculto `sitio_web`; si viene con texto es un robot | `ProtegerFormularioPublico` |
| Token de tiempo | `_t` cifrado con la hora de emisión: envío más rápido que 2 s, vencido (2 h) o adulterado → rechazo | `ProtegerFormularioPublico` |
| Anti-scripts / anti-agentes | 403 a curl, python, headless, selenium, puppeteer, playwright, bots y a quien no envía User-Agent | `ProtegerFormularioPublico` |
| Bloqueo de cuenta | 10 fallos de clave consecutivos → `bloqueado` (lo desbloquea un admin). Un captcha mal resuelto **no** suma (evita bloquear cuentas ajenas) | `AutenticacionController` |
| Respuestas genéricas | Mismo mensaje exista o no el correo / esté activa o no la cuenta | login y recuperación |
| Política de claves | ≥10 caracteres, 3 de 4 tipos, sin repeticiones, sin palabras comunes, sin el usuario del correo | `Nucleo/Seguridad/ReglaClaveSegura.php` |
| Clave temporal | Inicial o reseteada: obliga a cambiarla antes de operar | `ExigirCambioClave` |
| Recuperación | Enlace de un solo uso, 60 min, solo hash del token en la base, 3 pedidos/hora | `RecuperacionClaveController` |
| Cabeceras | CSP (solo recursos propios, sin scripts en línea), anti-clickjacking, `nosniff`, `no-store`, HSTS bajo HTTPS | `CabecerasSeguridad` |
| Sesión | Se regenera al ingresar; `.env.example`: 30 min, cookie `SameSite=strict`, cierre al salir del navegador | `.env.example` |
| Auditoría | `login`, `login_fallido`, `login_bloqueado`, `login_captcha_incorrecto`, `bot_detectado`, `cambio_clave`, `reset_clave`, etc. | `auditoria_movimientos` |

## En producción (obligatorio)
- Servir por **HTTPS** y poner `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`, `APP_ENV=production`.
- Dejar `SEGURIDAD_BLOQUEAR_AUTOMATIZACION=true` (en desarrollo local se pone `false` para poder automatizar capturas).
- Detrás de un proxy/balanceador, configurar los proxies de confianza para que la IP real llegue a los límites.
- Usuario de base sin `DROP`/`TRUNCATE`; correo real (`MAIL_*`) para la recuperación de clave.

## Límites conocidos y pendiente
- Un captcha de imagen frena robots simples, no a un agente con visión: por eso hay más capas y por eso hay más capas. **Segundo factor (TOTP, hecho 18/12/2026):** obligatorio para administradores y gerentes (opcional para el resto, config `seguridad.segundo_factor_roles`). Alta en *Mi cuenta > Segundo factor* con QR y confirmación con el primer código; 8 códigos de respaldo de un solo uso (solo se guarda su hash, nunca se borran: pasan a *usado*); el secreto se guarda cifrado y nunca se audita; un código no se puede reutilizar; el segundo paso del ingreso tiene límite de 5 intentos por minuto (usuario+IP) y deja auditoría (`sf_fallido`, `sf_bloqueado`, `sf_activado`, `sf_respaldo_usado`, `sf_reiniciado`). Quien lo exige y no lo activó solo puede ir a activarlo. Recuperación si se pierde el teléfono y los respaldos: `php artisan usuarios:reiniciar-segundo-factor <correo>` (auditado). Pendiente: cerrar las otras sesiones al cambiar la clave y aviso por mail de ingreso desde equipo nuevo (requieren SMTP).
- Pendiente también: cerrar otras sesiones al cambiar la clave, aviso por correo ante un ingreso desde un equipo nuevo, y lista de IPs permitidas para administración.
