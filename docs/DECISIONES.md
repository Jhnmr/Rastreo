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

## 2026-12-16 · Zonas por nombre de lugar y no por polígonos en el mapa
Una zona es una lista de ciudades, cantones o provincias, comparada sin tildes ni mayúsculas con la dirección que
manda la tienda (primero la ciudad y, si no, la provincia). Dibujar polígonos exigiría convertir cada dirección en
coordenadas con un servicio de pago o poco confiable en Centroamérica; los nombres de lugar ya vienen en cada
pedido y Daniel los entiende sin ayuda. Un transportista sin zonas cubre cualquier lugar.

## 2026-12-16 · Asignación automática por carga, con documentos al día
Le toca al transportista con menos paquetes pendientes entre los que cubren la zona, respetando su máximo por
día. Por defecto salta a quien tenga un documento obligatorio vencido o faltante (se puede apagar en Ajustes):
mandar a alguien con la licencia o el seguro vencidos es un riesgo para la empresa. La asignación a mano no se
bloquea, solo avisa, porque el despachador puede tener una razón. El modo por defecto es a mano: hay pocos
transportistas y Daniel decide cuándo encenderla.

## 2026-12-16 · Documentos como historial y no como campos de la ficha
Cada licencia, marchamo o seguro es una fila con su vencimiento y su archivo, en lugar de columnas fijas en la
ficha. Así al renovar queda el anterior como respaldo (útil para reclamos y temas de recursos humanos) y se pueden
agregar tipos nuevos sin cambiar la base de datos. Cuenta el que vence más tarde. Qué documentos exige cada
vehículo vive en `config/rastreo.php`.

## 2026-12-16 · Ubicación solo con paquetes en la calle, sin tiempo real
El celular manda su posición mientras el transportista tiene envíos "en camino" o con un intento fallido y tiene
abierta la app; el servidor rechaza los puntos fuera de esos momentos, así nunca se sigue a nadie en su tiempo
libre. No es tiempo real (Daniel no lo necesita): un punto cada 45 segundos como mucho, y el mapa se actualiza al
recargar. Un navegador web no puede mandar la ubicación con la pantalla apagada; para eso haría falta una app
instalada, que queda fuera por ahora. Los recorridos se borran a los 30 días.

## 2026-12-16 · Mapa con Leaflet y OpenStreetMap
Leaflet se empaqueta con Vite solo en la página del mapa, así el celular del transportista no lo descarga. Los
mapas de OpenStreetMap son gratis para poco uso, con la atribución visible; el servidor de mapas se cambia en el
`.env` si algún día hace falta. La ruta para manejar se abre en Google Maps o Waze, que ya tienen el tráfico.

## 2026-12-16 · "Hoy" en la hora de la empresa
El servidor guarda todo en UTC. Para la ruta del día, los vencimientos y el mapa, "hoy" se calcula en
`RASTREO_TIMEZONE` (America/Managua por defecto, UTC-6): sin esto, después de las 6 p. m. el sistema creería que
ya es mañana.

## 2026-12-16 · Pago como movimientos con la tarifa del día
Lo que se le debe al transportista es una lista de movimientos (`courier_earnings`), no un cálculo al final del
mes: cada entrega, intento, extra, kilómetro, gasto aprobado o ajuste queda con su tarifa y su monto. Así cambiar
una tarifa no altera lo ya ganado, el transportista ve exactamente de dónde sale su pago y una liquidación solo
marca los movimientos como pagados. Rastreo no mueve dinero: se anota el pago hecho por SINPE o transferencia.

## 2026-12-16 · Tarifa justa para paquetería
Daniel pidió pagar lo más justo posible para paquetería (no como taxi). Por eso el pago combina un monto por
entrega (el trabajo principal), un monto menor por intento fallido (igual manejó hasta allá), un extra por zona
(lejos o de difícil acceso) y por tamaño del paquete, y un monto por kilómetro recorrido. Todo es configurable y
se puede dejar en cero lo que no se quiera usar.

## 2026-12-16 · Kilómetros con el recorrido del celular, al cerrar la caja
Los kilómetros salen de sumar los tramos entre los puntos de ubicación del día, descartando puntos con más de
100 m de error, temblores de menos de 20 m y saltos imposibles (más de 150 km/h). Se calculan una vez, al cerrar
la caja, para que el despachador los vea junto con el efectivo y no cambien después. Si el celular no compartió la
ubicación, ese día no suma kilómetros; se puede compensar con un ajuste.

## 2026-12-16 · Excel con OpenSpout y PDF con DomPDF
OpenSpout escribe .xlsx sin cargar todo en memoria y DomPDF genera el PDF desde la misma tabla Blade que se ve
en pantalla; ninguno necesita programas instalados en el servidor, así funcionan en hosting compartido.

## 2026-12-16 · Calificación desde el enlace de seguimiento
El cliente no tiene cuenta: el código de seguimiento (aleatorio, 31^8 combinaciones) es lo que le permite
calificar, solo si el envío ya se entregó y una sola vez, con límite de intentos por minuto.

## 2026-12-16 · Reclamos con el código de seguimiento y reglas que solo aprueban
El cliente reclama desde su enlace de seguimiento, sin cuenta, como ya hace para calificar. Las reglas
automáticas resuelven los casos claros al instante (devoluciones a tiempo y reembolsos pequeños con foto de un
cliente sin reclamos recientes) y nunca rechazan: un "no" lo da siempre una persona, que ve la prueba de entrega
al lado. Así los reembolsos automáticos que pidió Daniel no se vuelven un coladero ni un muro.

## 2026-12-16 · La devolución es un envío al revés
Aprobar una devolución crea un envío de tipo `return` desde la casa del cliente a la bodega, con su propio código
de seguimiento. Usa todo lo que ya existe: zonas, asignación, ruta del día, prueba al recibir y pago al
transportista. Al entregarse en la bodega, su reclamo queda resuelto. A la tienda no se le manda el webhook de
estados de estas recolecciones (no son pedidos suyos); se entera por `claim.updated`.

## 2026-12-16 · Rastreo decide el reembolso; el dinero lo mueve quien lo cobró
Si el pedido se pagó en línea, la tienda recibe `claim.updated` con el monto y lo devuelve por el mismo medio. Si
se pagó al recibir, la oficina devuelve el efectivo o hace un SINPE y marca el reclamo como resuelto. Cobrarle
al transportista es opcional y queda como un ajuste visible en su estado de cuenta.

## 2026-12-16 · Guías fijas y preguntas frecuentes editables
Las guías se escriben en las vistas y usan los valores reales de Ajustes (plazos, intentos, reglas), así nunca
quedan desactualizadas. Lo propio de cada empresa va en preguntas frecuentes que escribe el administrador en
Markdown; el HTML se escapa para que nada de lo escrito se ejecute en la página.

## 2026-12-16 · Tienda y Rastreo se hablan por host.docker.internal

En local cada app tiene su propio `compose.yaml`. En lugar de una red de Docker compartida (que depende del nombre
de la carpeta), los dos contenedores llegan al otro por los puertos publicados en tu computadora:
`host.docker.internal` con `host-gateway`. Así cada proyecto sigue funcionando solo, y el script de Rastreo
escribe la conexión en el `.env` de la tienda en lugar de pedir que se copie a mano.

## App instalable y demo pública (2026-12-17)

El service worker guarda solo estilos, scripts, íconos y la página sin conexión. Las páginas del panel y del
seguimiento siempre se piden a la red: así un celular perdido no deja direcciones ni teléfonos de clientes
guardados, y nadie ve un estado de entrega viejo. La ruta sin internet queda para más adelante si hace falta.

La demo pública usa el plan gratuito de Render con Docker y SQLite, y recarga los datos de muestra en cada
arranque. `rastreo:demo` sigue negándose fuera del entorno local salvo con `RASTREO_DEMO_PUBLIC=true`. El envío
"en camino" tiene un código fijo (`TRK-MUESTRA2`) solo en ese modo; en uso normal todos los códigos son al azar.

