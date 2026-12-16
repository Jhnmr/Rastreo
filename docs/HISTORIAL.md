# Historial del proyecto

Registro de lo que se ha hecho, de lo más reciente a lo más antiguo.

## 2026-12-16 · Etapa 11: seguimiento, prueba de entrega y entregas fallidas

- Proyecto nuevo, separado de la tienda: Laravel 13, Bootstrap 5, español e inglés.
- **Roles**: administrador, despachador y transportista. El primer administrador se crea con
  `php artisan rastreo:create-admin`; el resto, desde **Equipo**, con una contraseña aleatoria que se muestra una
  sola vez. Desactivar a alguien cierra su sesión abierta.
- **Tiendas conectadas**: cada una con su token (guardado como hash, se ve una sola vez) y un webhook opcional
  firmado con HMAC-SHA256. API v1 para crear, consultar y cancelar envíos (`docs/API.md`). Mandar la misma
  referencia dos veces no duplica el envío.
- **Envíos**: lista con filtros por estado, transportista y búsqueda; alta a mano para pedidos por teléfono o
  WhatsApp; asignar, reprogramar, devolver a bodega o cancelar; historial e intentos con foto, firma y ubicación.
- **Mis entregas** (transportista, en el celular): Waze, Google Maps, llamar, mensajes de WhatsApp ya escritos
  con el enlace de seguimiento, "Voy en camino", entregar con foto, firma con el dedo, quién recibe y confirmación
  del cobro, o registrar un intento fallido con motivo, foto y fecha para reintentar. Al llegar al máximo de
  intentos el paquete pasa a **Devuelto a la bodega**.
- **Seguimiento público** `/seguimiento`: código `TRK-` de 8 caracteres, línea de tiempo con flechas, en el idioma
  del cliente, sin mapa ni datos personales. Correo al cliente en cada paso (se puede apagar por tienda).
- **Ajustes**: nombre, WhatsApp y correo de contacto; foto y firma obligatorias siempre, solo al cobrar u
  opcionales; intentos antes de devolver (1 a 5).
