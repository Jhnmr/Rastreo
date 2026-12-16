# Rastreo

Seguimiento de entregas y transportistas. Una app propia, separada de la tienda: la tienda le manda cada
pedido por una API y Rastreo se encarga de asignarlo, seguirlo y avisar al cliente.

## Qué hace

- **Seguimiento para el cliente** en `/seguimiento`, con un código como `TRK-7K2M9QXA`: una línea de tiempo
  ligera, sin mapa y sin datos personales.
- **App del transportista** ("Mis entregas", pensada para el celular): Waze y Google Maps, mensajes de WhatsApp
  ya escritos, "Voy en camino", entrega con **foto, firma con el dedo y quién recibe**, y **entregas fallidas**
  con motivo y reprogramación.
- **Panel** para administradores y despachadores: envíos (de la tienda o creados a mano), asignación,
  intentos con su prueba, equipo, tiendas conectadas, ajustes y actividad.
- **API con token** para tiendas y **webhook firmado** para avisarles de cada cambio (ver [docs/API.md](docs/API.md)).

## Roles

| Rol | Qué puede hacer |
| --- | --- |
| Administrador | Todo: envíos, equipo, tiendas conectadas, ajustes y actividad |
| Despachador | Envíos: crear, asignar, reprogramar, devolver a bodega o cancelar |
| Transportista | Solo sus entregas, desde el celular |

## Instalar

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

## Desarrollo

- Pruebas: `php artisan test`
- Estilo: `vendor/bin/pint`
- Historial de cambios: [docs/HISTORIAL.md](docs/HISTORIAL.md) · Plan: [docs/ROADMAP.md](docs/ROADMAP.md) ·
  Decisiones: [docs/DECISIONES.md](docs/DECISIONES.md)
