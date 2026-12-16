# Rastreo

Seguimiento de entregas y transportistas. Una app propia, separada de la tienda: la tienda le manda cada
pedido por una API y Rastreo se encarga de asignarlo, seguirlo y avisar al cliente.

## Qué hace

- **Seguimiento para el cliente** en `/seguimiento`, con un código como `TRK-7K2M9QXA`: una línea de tiempo
  ligera, sin mapa y sin datos personales.
- **App del transportista** ("Mi ruta", pensada para el celular): las paradas del día en orden, "Salir a ruta",
  la ruta completa en Google Maps, Waze, mensajes de WhatsApp ya escritos, entrega con **foto, firma con el dedo
  y quién recibe**, y **entregas fallidas** con motivo y reprogramación.
- **Panel** para administradores y despachadores: envíos (de la tienda o creados a mano), asignación a mano,
  en grupo o **automática por zona**, **mapa** (OpenStreetMap) con la última ubicación de cada transportista y su
  recorrido, rutas del día, intentos con su prueba, equipo, tiendas conectadas, ajustes y actividad.
- **Ficha del transportista**: datos laborales, vehículo, zonas que reparte y **documentos con vencimiento**
  (licencia, marchamo, RTV, seguro...), con avisos antes de que venzan.
- **Pago al transportista** por entrega, intento, zona, tamaño y kilómetro; **cierre de caja** diario,
  **gastos** con comprobante y reembolso, liquidaciones y **reportes** en PDF y Excel.
- **Reclamos y devoluciones** desde el seguimiento, con reglas automáticas, recolección de devoluciones,
  reembolsos y descuento opcional al transportista.
- **Ayuda** para clientes (`/ayuda`) y guías para el transportista, el despacho y la administración, con
  preguntas frecuentes editables.
- **Calificación** de 1 a 5 estrellas que deja el cliente en su página de seguimiento.
- **API con token** para tiendas y **webhook firmado** para avisarles de cada cambio (ver [docs/API.md](docs/API.md)).

## Roles

| Rol | Qué puede hacer |
| --- | --- |
| Administrador | Todo: envíos, equipo y fichas, zonas, pagos, gastos, reportes, tiendas, ajustes y actividad |
| Despachador | Envíos (crear, asignar, reprogramar, devolver a bodega o cancelar), mapa, rutas y cierre de caja |
| Transportista | Su ruta, sus entregas, sus gastos y sus pagos, desde el celular |

## Probar en tu computadora

Con Docker y un solo comando, al lado de la tienda (`~/Store`):

```bash
./probar-local.sh
```

Levanta Rastreo en http://localhost:8090, carga datos y usuarios de prueba (contraseñas al azar, solo local) y
conecta la tienda si la encuentra. Paso a paso, con la prueba completa tienda → Rastreo:
[docs/PROBAR-EN-LOCAL.md](docs/PROBAR-EN-LOCAL.md).

## Instalar en un servidor

Requiere PHP 8.3+ (8.4 en producción), Composer y Node 22.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm ci && npm run build
php artisan rastreo:create-admin tu-correo@ejemplo.com --name="Tu nombre"
```

El último comando muestra una contraseña aleatoria una sola vez. Entra en `/entrar`.

Para conectar la tienda: **Tiendas conectadas → Conectar tienda**, copia el token y la dirección de la API, y
pégalos en la tienda.

Tareas programadas: el servidor debe correr `php artisan schedule:run` cada minuto (en cPanel, un cron). Así salen
los lunes el resumen de documentos por vencer (`rastreo:document-alerts`) y cada noche se borran los recorridos
viejos (`rastreo:prune-locations`).

El mapa usa los servidores gratuitos de OpenStreetMap, pensados para poco uso. Si algún día se usa mucho, se
cambia `RASTREO_MAP_TILES` en el `.env` por otro proveedor; `RASTREO_MAP_LAT` y `RASTREO_MAP_LNG` fijan el
centro inicial del mapa.

## Desarrollo

- Pruebas: `php artisan test`
- Estilo: `vendor/bin/pint`
- Historial de cambios: [docs/HISTORIAL.md](docs/HISTORIAL.md) · Plan: [docs/ROADMAP.md](docs/ROADMAP.md) ·
  Decisiones: [docs/DECISIONES.md](docs/DECISIONES.md)
