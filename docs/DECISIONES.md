# Decisiones de diseño

## 2026-12-16 · App propia en lugar de un módulo de la tienda
Daniel pidió el sistema de transportistas en un repositorio aparte. Rastreo es una app Laravel independiente con su
propia base de datos y su propio equipo; la tienda solo le manda los pedidos por la API y recibe los cambios por
el webhook. Así puede servir a más de una tienda (o a ventas por WhatsApp creadas a mano) y crecer con rutas,
zonas y pagos sin tocar la tienda.

## 2026-12-16 · Roles en una columna y no con un paquete de permisos
Hay tres roles fijos (administrador, despachador, transportista) y cada pantalla pide uno con un Gate
(`admin`, `manage-shipments`, `deliver`). Una columna `users.role` es suficiente y más fácil de entender que
un sistema de permisos configurable; si hace falta afinar más, se cambia en un solo lugar.

## 2026-12-16 · Token de tienda guardado como hash y webhook firmado
El token (`rst_` + 40 caracteres) se muestra una sola vez y en la base solo queda su SHA-256, como una
contraseña. Los avisos a la tienda llevan `X-Rastreo-Signature` (HMAC-SHA256 del cuerpo con un secreto propio
de la tienda, guardado cifrado) para que la tienda pueda comprobar que vienen de Rastreo. Se envían en el
momento, con 5 segundos de espera, porque en hosting compartido no siempre hay cola de trabajos; si fallan, la
tienda puede consultar el estado por la API.

## 2026-12-16 · Seguimiento público con código aleatorio y sin datos personales
El cliente rastrea con `TRK-` y 8 caracteres sin 0/O ni 1/I/L (31^8 combinaciones), no con el número de pedido
de la tienda. La página no pide cuenta, así que solo muestra el estado, la ciudad, el primer nombre del
transportista y quién recibió; nada de dirección, teléfono, correo ni productos. No lleva mapa: Daniel la quiere
ligera; el mapa queda para el panel (Etapa 12).

## 2026-12-16 · Prueba de entrega privada y cobro obligatorio
Cada intento se guarda en `delivery_attempts` (entregado o fallido, con motivo, foto, firma y coordenadas). Fotos
y firmas van al disco privado; la foto se re-codifica a WebP sin metadatos y la firma (PNG en base64) se vuelve a
dibujar antes de guardarla. Si el envío trae monto contra entrega, el transportista debe marcar "Cobré" para
poder entregarlo, así no se cierra un envío sin cobrar por descuido. La ubicación se toma solo al confirmar y
servirá para calcular kilómetros en la Etapa 13.
