# Demo pública gratuita (Render)

La demo sirve para mostrar Rastreo funcionando, por ejemplo en un portafolio. **No es un Rastreo real**:
usa SQLite dentro del contenedor y en cada arranque borra la base y vuelve a cargar los datos de muestra
(`php artisan rastreo:demo` con `RASTREO_DEMO_PUBLIC=true`).

## Publicarla (una sola vez)

1. Entra a [render.com](https://render.com) con tu cuenta de GitHub.
2. **New → Blueprint** y elige el repositorio `Jhnmr/Rastreo`. Render lee `render.yaml` y crea el servicio
   `rastreo-demo` con el plan gratuito.
3. Al terminar el despliegue, abre `https://….onrender.com/seguimiento/TRK-MUESTRA2`: es el envío de muestra
   que va en camino. Ese enlace se puede poner en el portafolio.

## Qué esperar del plan gratuito

- Se duerme tras 15 minutos sin visitas; la primera visita después tarda cerca de un minuto en despertar.
- Al despertar o redesplegar, la base vuelve a los datos de muestra.
- Los correos no se envían: quedan en el registro.

## Usuarios del panel

Administrador, despacho y dos transportistas se crean con **contraseñas al azar en cada arranque**. Solo aparecen
en los registros del servicio en Render (**Logs**). Con el usuario de un transportista, desde el celular, se puede
instalar la app ("Agregar a la pantalla de inicio") y ver "Mi ruta".

## Archivos

| Archivo | Qué hace |
| --- | --- |
| `render.yaml` | Define el servicio web gratuito con Docker |
| `docker/demo/Dockerfile` | Compila los estilos con Node y sirve Laravel con FrankenPHP (PHP 8.4) |
| `docker/demo/start.sh` | Crea la base, carga la demo, guarda la caché de configuración y arranca el servidor |
