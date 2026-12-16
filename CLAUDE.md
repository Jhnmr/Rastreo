# Notas para quien trabaje en este repositorio

Rastreo: seguimiento de entregas y transportistas, hecho con Laravel 13 (PHP 8.4 en producción, mínimo 8.3).
Recibe envíos de la tienda (repositorio `Jhnmr/Store`) por una API con token, y también se pueden crear a mano.

## Reglas del proyecto

- Todo texto visible pasa por `__()` y se traduce en `lang/es.json` y `lang/en.json`.
- Nada del negocio (nombre, WhatsApp, reglas de prueba de entrega) va fijo en el código: se lee con
  `App\Support\Settings`, con valores por defecto en `config/rastreo.php`.
- No crear usuarios con contraseñas conocidas en seeders. El primer administrador se crea con
  `php artisan rastreo:create-admin`.
- La página pública de seguimiento no muestra datos personales (dirección exacta, teléfono, correo, productos).
- Fotos y firmas de entrega van al disco privado (`local`); solo el personal las ve.
- Cada cambio de fase se registra en `docs/HISTORIAL.md` y se marca en `docs/ROADMAP.md`;
  las decisiones de diseño van en `docs/DECISIONES.md`. La API se documenta en `docs/API.md`.

## Comandos

- Pruebas: `php artisan test`
- Estilo de código: `vendor/bin/pint`
- Primer administrador: `php artisan rastreo:create-admin correo@ejemplo.com --name="Nombre"`
