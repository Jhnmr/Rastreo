# Historial del proyecto

Registro de lo que se ha hecho, de lo más reciente a lo más antiguo.

## 2026-12-16 · Etapa 12: fichas, zonas, ruta del día y mapa

- **Ficha del transportista** (Equipo → Ficha, solo administradores): cédula, fecha de ingreso, contacto de
  emergencia, vehículo (tipo, placa, marca), tipo de licencia, paquetes por día como máximo, zonas que reparte y
  notas internas.
- **Documentos con vencimiento**: licencia, marchamo, RTV, seguro, identidad, hoja de delincuencia, contrato u
  otro, con número, fecha de vencimiento y foto o PDF en el disco privado. Al renovar se agrega el nuevo y el
  viejo queda de historial. En moto, carro o camioneta son obligatorios licencia, marchamo, RTV y seguro; en
  bicicleta o a pie, ninguno. El equipo muestra "al día", "por vencer" o "vencidos o faltantes"; el transportista
  ve el aviso en su ruta y los lunes llega un resumen por correo a los administradores.
- **Zonas de reparto** (solo administradores): nombre, color y la lista de ciudades, cantones o provincias que
  cubre (sin importar tildes ni mayúsculas). Cada envío nuevo cae solo en su zona; también se puede elegir a mano.
- **Asignación**: a mano, marcando varios envíos a la vez, o automática. La automática elige entre los
  transportistas de la zona (o sin zonas) con documentos al día y espacio en su día, al que tenga menos paquetes
  pendientes. En Ajustes se decide si los envíos nuevos se asignan solos al entrar.
- **Mi ruta** (antes "Mis entregas"): las paradas de hoy numeradas y ordenables con flechas, total por cobrar,
  "Salir a ruta" (marca en camino todo lo asignado y avisa a cada cliente), la ruta en Google Maps con las
  primeras 10 paradas y lo de los próximos días aparte.
- **Ubicación**: mientras el transportista tiene paquetes en la calle y su pantalla abierta, el celular manda su
  posición cada 45 segundos (ajustable de 30 a 300); puede pausarlo. Los recorridos se borran a los 30 días.
- **Mapa y rutas** (administradores y despachadores): mapa de OpenStreetMap con la última ubicación de cada
  transportista, las entregas y los intentos fallidos del día y, al elegir a alguien, su recorrido. Al lado, cómo
  va el día de cada uno; desde ahí se abre y se ordena su ruta. Se pueden ver días anteriores.
- Arreglo: volver a asignar un paquete devuelto a la bodega al mismo transportista ahora sí lo deja "asignado".
- "Hoy" se calcula en la zona horaria de la empresa (`RASTREO_TIMEZONE`), no en la del servidor.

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
