# Rastreo

Seguimiento de entregas y transportistas. Una app propia, separada de la tienda: la tienda le manda cada
pedido por una API y Rastreo se encarga de asignarlo, seguirlo y avisar al cliente.

[![Pruebas](https://github.com/Jhnmr/Rastreo/actions/workflows/tests.yml/badge.svg)](https://github.com/Jhnmr/Rastreo/actions/workflows/tests.yml)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777bb4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20?logo=laravel&logoColor=white)
![PWA](https://img.shields.io/badge/PWA-instalable-0f766e)

**Demo pública:** [rastreo-demo.onrender.com/seguimiento/TRK-MUESTRA2](https://rastreo-demo.onrender.com/seguimiento/TRK-MUESTRA2)
(envío de muestra en camino; el plan gratuito tarda cerca de un minuto en despertar). Detalles en [docs/DEMO.md](docs/DEMO.md).

| Cliente: seguimiento | Transportista: mi ruta | Transportista: entrega |
| --- | --- | --- |
| ![Seguimiento en el teléfono](docs/capturas/movil-seguimiento.jpg) | ![Mi ruta](docs/capturas/movil-ruta.jpg) | ![Entrega con foto y firma](docs/capturas/movil-entrega.jpg) |

| Oficina: envíos | Oficina: detalle del envío |
| --- | --- |
| ![Lista de envíos](docs/capturas/envios.jpg) | ![Detalle del envío](docs/capturas/envio.jpg) |

```mermaid
flowchart LR
    T[Tienda<br/>Jhnmr/Store] -- API con token --> R[Rastreo]
    R -- webhook firmado --> T
    O[Oficina: despacho y caja] --> R
    C[Transportista<br/>PWA en el celular] -- estados, foto, firma, ubicación --> R
    R --> P[Seguimiento público<br/>sin datos personales]
    R --> M[Correo y WhatsApp al cliente]
```

## Lo más importante

- **Seguimiento para el cliente** con un código como `TRK-MUESTRA2`, sin mapa y sin datos personales.
- **App del transportista** instalable en el celular: ruta del día, Waze y Google Maps, WhatsApp con mensajes listos, entrega con foto y firma, y entregas fallidas con motivo.
- **Panel de despacho:** asignación a mano o automática por zona, mapa con la ubicación de cada transportista y cierre de caja.
- **Pagos al transportista** por entrega, zona y kilómetro; gastos con comprobante y reportes en PDF y Excel.
- **API con token y webhook firmado** para recibir pedidos de la tienda ([docs/API.md](docs/API.md)).

**Stack:** Laravel 13 · PHP 8.4 · Bootstrap 5.3 · Leaflet / OpenStreetMap · PWA · Docker · GitHub Actions

## Probar en local

```bash
./probar-local.sh
```

Necesita Docker. Paso a paso en [docs/PROBAR-EN-LOCAL.md](docs/PROBAR-EN-LOCAL.md); roles, instalación en un servidor y
desarrollo en [docs/DETALLES.md](docs/DETALLES.md).

## Licencia

Código privado. Todos los derechos reservados. Se puede ver como muestra de trabajo; no se permite copiarlo,
usarlo ni redistribuirlo sin permiso del autor.
