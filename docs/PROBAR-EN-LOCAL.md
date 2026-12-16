# Probar Rastreo en tu computadora (junto con la tienda)

Rastreo es otra app de Laravel (PHP), separada de la tienda. Se prueba igual que la tienda: con Docker y un solo
comando. Las dos pueden correr al mismo tiempo porque usan puertos distintos:

| | Tienda | Rastreo |
|---|---|---|
| Página | http://localhost:8080 | http://localhost:8090 |
| Correos de prueba | http://localhost:8025 | http://localhost:8026 |
| Base de datos | localhost:3307 | localhost:3308 |

## 1. Descargar Rastreo (una sola vez)

Ponlo al lado de la tienda, en tu carpeta personal:

```bash
cd ~
git clone https://github.com/Jhnmr/Rastreo.git
```

Debe quedar así: `~/Store` (la tienda) y `~/Rastreo`.

## 2. Arrancar todo

Primero la tienda (si ya la tienes andando, actualízala para que pueda hablar con Rastreo):

```bash
cd ~/Store
git pull
./probar-local.sh
```

Después Rastreo:

```bash
cd ~/Rastreo
./probar-local.sh
```

La primera vez tarda varios minutos. Al final verás:

- Las direcciones de arriba.
- Los **usuarios de prueba** de Rastreo (administrador, despacho y dos transportistas) con contraseñas al azar.
  Se crean la primera vez y se conservan (quedan en `storage/app/private/usuarios-de-prueba.txt`, fuera de git).
  Para cambiarlas: `./probar-local.sh --nuevas-contrasenas`.
- "El .env de la tienda ya apunta a Rastreo": el script encontró `~/Store`, le puso `RASTREO_URL`,
  `RASTREO_TOKEN` y `RASTREO_WEBHOOK_SECRET` y guardó una copia del `.env` anterior en `.env.antes-de-rastreo`.

Si tu tienda está en otra carpeta: `TIENDA=/ruta/a/la/tienda ./probar-local.sh`.

Rastreo trae datos de ejemplo: tres zonas (Centro, Norte y Este), dos transportistas con su ficha y documentos
(uno vence pronto, para ver el aviso) y siete envíos de hoy en distintos estados.

## 3. Probar el recorrido completo (tienda → Rastreo → tienda)

1. **Compra en la tienda** (http://localhost:8080) como invitado. En el envío elige **entrega a domicilio** (no
   "Retiro en tienda"; esos no van a Rastreo).
2. **Panel de la tienda** (http://localhost:8080/admin) → Pedidos → abre el pedido y cámbialo a **Pagado** o
   **En preparación**. En la ficha aparece el código `TRK-...` con su enlace.
3. **Rastreo** (http://localhost:8090/entrar) con el usuario **despacho** → Envíos: ahí está el pedido. Asígnalo
   a "Transportista Moto".
4. Cierra sesión (o abre una ventana privada) y entra como **moto@rastreo.test**. En **Mi ruta** está la parada:
   toca **Voy en camino**. En la tienda, el pedido pasa a **Enviado**.
5. Toca **Entregar**: sube una foto cualquiera (es obligatoria; se cambia en Ajustes), escribe quién recibe,
   firma con el mouse si es contra entrega y confirma. En la tienda, el pedido pasa a
   **Entregado** (y a pagado, si era contra entrega).
6. Abre el enlace `TRK-...` (en la ficha del pedido o en http://localhost:8090/seguimiento): es lo que ve el
   cliente. Desde ahí puede calificar la entrega o hacer un reclamo.
7. Los correos que se habrían mandado están en http://localhost:8026 (Rastreo) y http://localhost:8025 (tienda).

Otras cosas para mirar con el usuario **admin**: Mapa y rutas, Caja del día, Pago a transportistas, Reportes,
Reclamos, Zonas y Ajustes. El mapa necesita internet para dibujar las calles.

## 4. Apagar, volver a encender y empezar de cero

```bash
docker compose stop          # apagar
./probar-local.sh            # volver a encender
./probar-local.sh --reiniciar  # borrar la base de datos de Rastreo y empezar de cero
```

**¿Se descarga todo cada vez? No.** La primera vez se bajan las imágenes de Docker y las librerías de PHP
(`vendor/`) y de JavaScript (`node_modules/`). Después el script solo las instala de nuevo si cambian (por
ejemplo, tras un `git pull` que agrega una librería), y solo recompila los estilos si cambió algo en `resources/`.
Volver a encender no llena el disco: se reutiliza lo mismo. Para ver cuánto ocupa Docker: `docker system df`;
para borrar lo que ya no usa: `docker system prune`.

El token de la tienda también se conserva; con `--nuevas-contrasenas` se crea otro y el `.env` de la tienda se
actualiza solo.

## Problemas comunes

- **El pedido no aparece en Rastreo.** Revisa que el pedido sea a domicilio y que esté en Pagado o En
  preparación. En la ficha del pedido de la tienda usa **Mandar a Rastreo ahora**. Si da error, corre de nuevo
  `./probar-local.sh` en Rastreo (renueva el token y reinicia la tienda) y vuelve a intentarlo.
- **"La tienda es vieja y su contenedor no ve a Rastreo".** Haz `git pull` en la tienda y corre su
  `./probar-local.sh`.
- **La tienda no cambia a Enviado/Entregado.** Rastreo le avisa por `http://host.docker.internal:8080`. Si tu
  computadora tiene un cortafuegos (ufw) activo, permite el tráfico de Docker:
  `sudo ufw allow from 172.16.0.0/12` (las redes internas de Docker).
- **Otro programa ya usa el puerto 8090.** `APP_PORT=8091 ./probar-local.sh` (usa ese número en las direcciones).
