# API de Rastreo (v1)

Para que una tienda mande sus pedidos a Rastreo y sepa en qué van.

- Dirección base: `https://TU-DOMINIO/api/v1`
- Autenticación: cabecera `Authorization: Bearer rst_...` con el token de **Tiendas conectadas**.
- Formato: JSON (`Content-Type: application/json`, `Accept: application/json`).
- Límite: 120 peticiones por minuto por dirección.

## Crear un envío

`POST /shipments`

```json
{
  "external_reference": "PED-ABC123",
  "customer": { "name": "Ana Pérez", "phone": "+506 8888 1234", "email": "ana@example.com" },
  "locale": "es",
  "address": { "line": "Del parque 200 m norte", "city": "Escazú", "region": "San José", "reference": "Casa verde" },
  "notes": "Llamar antes de llegar",
  "package_size": "medium",
  "items": [{ "name": "Camisa", "quantity": 2 }],
  "cash_on_delivery": { "amount": 15500, "currency": "CRC" }
}
```

Obligatorios: `external_reference`, `customer.name` y `address.line`. `package_size` es `small` (por defecto), `medium` o `large`. `cash_on_delivery` solo si el
transportista debe cobrar al entregar. `locale` es `es` o `en` (idioma de la página de seguimiento).

Respuesta `201` (o `200` si esa `external_reference` ya existía: se puede reintentar sin duplicar):

```json
{
  "tracking_code": "TRK-7K2M9QXA",
  "tracking_url": "https://TU-DOMINIO/seguimiento/TRK-7K2M9QXA",
  "external_reference": "PED-ABC123",
  "status": "received",
  "status_label": "Recibido",
  "courier": null,
  "zone": "Gran Área Metropolitana",
  "attempts": 0,
  "delivery_date": null,
  "delivered_at": null,
  "recipient_name": null,
  "cod_collected": false,
  "created_at": "2026-12-16T18:00:00+00:00"
}
```

`zone` es la zona de reparto que le tocó por la ciudad o provincia (`null` si ninguna). Si la asignación
automática está encendida, la respuesta ya puede traer `status: "assigned"` y el `courier`.

Errores de datos: `422` con `errors` por campo. Token malo o tienda desactivada: `401`.

## Consultar un envío

`GET /shipments/{tracking_code}` → mismo formato. Una tienda solo ve sus propios envíos (`404` si no).

## Cancelar un envío

`POST /shipments/{tracking_code}/cancel` con `{ "reason": "Pedido anulado" }` (opcional).
Responde `409` si ya fue entregado o cancelado.

## Estados

| `status` | Qué significa |
| --- | --- |
| `received` | Rastreo lo recibió; falta asignar transportista |
| `assigned` | Ya tiene transportista |
| `on_the_way` | El transportista salió a entregarlo |
| `failed` | Intento fallido; puede traer `delivery_date` para reintentar |
| `returned` | Se agotaron los intentos; el paquete regresó a la bodega |
| `delivered` | Entregado (`recipient_name`, `cod_collected`) |
| `cancelled` | Cancelado |

## Webhook

Si la tienda tiene webhook, Rastreo hace `POST` a esa dirección en cada cambio de estado:

```json
{
  "event": "shipment.status_changed",
  "tracking_code": "TRK-7K2M9QXA",
  "tracking_url": "https://TU-DOMINIO/seguimiento/TRK-7K2M9QXA",
  "external_reference": "PED-ABC123",
  "status": "delivered",
  "note": "Recibió: Ana Pérez",
  "attempts": 1,
  "delivery_date": null,
  "recipient_name": "Ana Pérez",
  "cod_collected": true,
  "courier": "Carlos Ruiz",
  "occurred_at": "2026-12-16T20:15:00+00:00"
}
```

Va firmado: la cabecera `X-Rastreo-Signature` es `sha256=` + HMAC-SHA256 del cuerpo exacto con el secreto
que aparece en la ficha de la tienda. Compárala con `hash_equals` antes de confiar en el aviso. Si la tienda
no responde en 5 segundos, el aviso queda en el log de Rastreo y el envío sigue su curso; la tienda puede
consultar el estado con `GET /shipments/{tracking_code}`.

### Reclamos

Cuando un cliente abre un reclamo, o cuando se aprueba, se rechaza o se resuelve, llega otro aviso con la misma
firma:

```json
{
  "event": "claim.updated",
  "claim_code": "CLM-4KD9QX",
  "tracking_code": "TRK-7K2M9QXA",
  "external_reference": "PED-ABC123",
  "type": "damaged",
  "status": "approved",
  "decision": "refund",
  "refund_amount": 6000,
  "currency": "CRC",
  "automatic": true,
  "return_tracking_code": null,
  "occurred_at": "2026-12-16T20:15:00+00:00"
}
```

`status`: `open`, `approved`, `rejected` o `resolved`. `decision`: `refund`, `replacement`, `return_pickup` o
`none`. Si el pedido se pagó en línea y `decision` es `refund`, la tienda devuelve ese monto al cliente. Con
`return_pickup`, `return_tracking_code` es el código de la recolección. De las recolecciones no llega el aviso
`shipment.status_changed`, porque no son pedidos de la tienda.
