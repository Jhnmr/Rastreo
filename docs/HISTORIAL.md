# Historial del proyecto

Registro de lo que se ha hecho, de lo más reciente a lo más antiguo.

## 2026-12-17 · App instalable, demo pública y capturas

- PWA para el personal: manifiesto (`/manifest.webmanifest`) que abre el panel, íconos, página sin conexión y un
  service worker que solo guarda archivos estáticos (nunca páginas con datos de clientes).
- Demo pública gratuita en Render (`render.yaml`, `docker/demo/`, guía en `docs/DEMO.md`). `rastreo:demo` acepta
  `RASTREO_DEMO_PUBLIC=true` para correr fuera del entorno local; el envío en camino usa el código fijo
  `TRK-MUESTRA2` para poder enlazarlo.
- En el celular, el aviso "Activa la ubicación..." ya no se sale de la pantalla: baja de línea.
- `TRUSTED_PROXIES` para servir bien con HTTPS detrás de un proxy.
- README con capturas del teléfono y de la oficina, diagrama y badges.

## 2026-12-16 · Probar en local: arranques rápidos y contraseñas que se conservan

- `probar-local.sh` solo instala composer y npm cuando cambian `composer.lock` o `package-lock.json` (o faltan
  `vendor/` y `node_modules/`), y solo recompila los estilos si cambió algo en `resources/`.
- `rastreo:demo` conserva las contraseñas de prueba y el token de la tienda entre ejecuciones;
  `--nuevas-contrasenas` los cambia.

## 2026-12-16 · Probar en local junto con la tienda

- `./probar-local.sh`: levanta Rastreo con Docker (PHP 8.4, nginx, MySQL y bandeja de correo) en puertos que no
  chocan con los de la tienda (8090, 3308 y 8026), carga datos de prueba y conecta la tienda local: le crea su
  token y escribe `RASTREO_URL`, `RASTREO_TOKEN` y `RASTREO_WEBHOOK_SECRET` en el `.env` de `~/Store`.
- `php artisan rastreo:demo` (solo con `APP_ENV=local`): tres zonas, un usuario por rol con contraseña al azar,
  dos transportistas con ficha y documentos y siete envíos de hoy en distintos estados.
- El seeder por defecto ya no crea un usuario con contraseña conocida.
- Guía: `docs/PROBAR-EN-LOCAL.md`.

## 2026-12-16 · Etapa 14: reclamos, devoluciones, reembolsos y ayuda

- **Reclamos del cliente** desde su página de seguimiento, sin cuenta: llegó dañado, falta un producto, producto
  equivocado, dice entregado pero no llegó, quiero devolverlo u otro. Con detalle, monto y foto (obligatoria si
  llegó dañado o equivocado), dentro de los días configurados desde la entrega y uno en curso a la vez.
- **Reglas automáticas**: una devolución pedida a tiempo se aprueba sola y se programa la **recolección** (un envío
  al revés hacia la bodega, que se asigna como cualquier otro). Un reembolso por daño, faltante o producto
  equivocado, con foto, hasta el monto configurado y sin reclamos del mismo cliente en 90 días, se aprueba solo.
  Lo demás lo revisa el administrador. Las reglas nunca rechazan.
- **Panel de reclamos** (solo administradores): detalle con la prueba de entrega, aprobar (reembolso, cambio,
  recolección o sin compensación) con mensaje al cliente y descuento opcional al transportista, rechazar con
  motivo y marcar como resuelto. La recolección cierra su reclamo sola al llegar a la bodega.
- El cliente recibe un correo en cada paso y la tienda un webhook `claim.updated` para devolver el dinero de los
  pedidos prepagados.
- **Ayuda**: `/ayuda` para clientes (seguimiento, entrega, reclamos y reembolsos, con los plazos reales) y una
  ayuda en el panel con la guía del transportista, la de despacho y la de administración según el rol. El
  administrador agrega **preguntas frecuentes** propias para clientes o para el equipo.

## 2026-12-16 · Etapa 13: pago al transportista, caja, gastos, reportes y calificación

- **Pago por movimientos**: cada entrega suma la tarifa por entrega más el extra de su zona y el de su tamaño
  (pequeño, mediano o grande); cada intento fallido suma su tarifa; los kilómetros se suman al cerrar la caja.
  Tarifas y moneda en Ajustes; el extra por zona, en cada zona. Lo ganado guarda la tarifa de su día.
- **Cierre de caja** (administradores y despachadores): por día y transportista, lo que cobró contra entrega
  contra lo que entregó en la oficina, con la diferencia anotada. Al cerrar se calculan los kilómetros con su
  recorrido. El administrador puede borrar un cierre para rehacerlo mientras no se haya pagado.
- **Gastos** (Mis gastos): el transportista sube la foto del comprobante; el administrador aprueba (se suma a su
  próximo pago) o rechaza con una nota.
- **Pagos** (solo administradores): saldo pendiente de cada uno, estado de cuenta, ajustes a mano (bonos,
  adelantos, descuentos) y "Registrar pago" hasta una fecha, con forma de pago y referencia. El transportista ve
  todo en **Mis pagos**.
- **Reportes** por periodo y transportista: entregados, fallidos, porcentaje de éxito, kilómetros, lo ganado,
  gastos reembolsados, lo cobrado y la calificación; en pantalla, PDF y Excel.
- **Calificación**: al recibir, el cliente califica de 1 a 5 estrellas con un comentario desde la página de
  seguimiento (una vez); el correo de entregado lo invita. El transportista ve su promedio y los comentarios.
- API: `package_size` opcional al crear un envío. El menú del administrador se agrupó en "Administración".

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
