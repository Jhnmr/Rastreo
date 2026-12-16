#!/usr/bin/env bash
# Levanta Rastreo en tu computadora con Docker para probarlo, y lo conecta con la tienda si la encuentra.
#
#   ./probar-local.sh              primera vez, o para volver a levantarlo
#   ./probar-local.sh --reiniciar  borra la base de datos local y empieza de cero
#   ./probar-local.sh --nuevas-contrasenas  cambia las contraseñas de prueba y el token de la tienda
#
# La tienda se busca en ../Store o en ~/Store (o en la carpeta que digas con TIENDA=/ruta ./probar-local.sh).
# Al terminar muestra las direcciones y los usuarios de prueba (solo para uso local).
set -euo pipefail
cd "$(dirname "$0")"

verde() { printf '\033[32m%s\033[0m\n' "$*"; }
amarillo() { printf '\033[33m%s\033[0m\n' "$*"; }
rojo() { printf '\033[31m%s\033[0m\n' "$*" >&2; }
paso() { printf '\n\033[1m==> %s\033[0m\n' "$*"; }

REINICIAR=0
NUEVAS=()
for arg in "$@"; do
    case "$arg" in
        --reiniciar) REINICIAR=1 ;;
        --nuevas-contrasenas) NUEVAS=(--nuevas-contrasenas) ;;
    esac
done
PORT="${APP_PORT:-8090}"
TIENDA_PORT="${TIENDA_PORT:-8080}"

# --- 1. Docker ---------------------------------------------------------------
paso "Revisando Docker"
if ! command -v docker >/dev/null 2>&1; then
    rojo "Docker no está instalado."
    cat <<'TXT'

Instálalo en Ubuntu con estos comandos (te pedirá tu contraseña):

    sudo apt update
    sudo apt install -y docker.io docker-compose-v2
    sudo usermod -aG docker $USER

Después cierra sesión y vuelve a entrar (o reinicia) y ejecuta otra vez:  ./probar-local.sh
TXT
    exit 1
fi
if ! docker info >/dev/null 2>&1; then
    rojo "Docker está instalado pero tu usuario no puede usarlo (o el servicio está apagado)."
    echo "Prueba con:  sudo systemctl enable --now docker && sudo usermod -aG docker \$USER  y vuelve a entrar a tu sesión."
    exit 1
fi
if ! docker compose version >/dev/null 2>&1; then
    rojo "Falta Docker Compose. Instálalo con:  sudo apt install -y docker-compose-v2"
    exit 1
fi
verde "Docker listo: $(docker --version)"

# --- 2. Archivo .env ---------------------------------------------------------
paso "Preparando la configuración (.env)"
export HOST_UID="$(id -u)" HOST_GID="$(id -g)"
if [[ ! -f .env ]]; then
    cp .env.example .env
    # Contraseña aleatoria para la base de datos local.
    DBPASS="$(tr -dc 'A-Za-z0-9' </dev/urandom | head -c 24 || true)"
    sed -i \
        -e "s|^APP_ENV=.*|APP_ENV=local|" \
        -e "s|^APP_DEBUG=.*|APP_DEBUG=true|" \
        -e "s|^APP_URL=.*|APP_URL=http://localhost:${PORT}|" \
        -e "s|^DB_CONNECTION=.*|DB_CONNECTION=mysql|" \
        -e "s|^# *DB_HOST=.*|DB_HOST=mysql|" \
        -e "s|^# *DB_PORT=.*|DB_PORT=3306|" \
        -e "s|^# *DB_DATABASE=.*|DB_DATABASE=rastreo|" \
        -e "s|^# *DB_USERNAME=.*|DB_USERNAME=rastreo|" \
        -e "s|^# *DB_PASSWORD=.*|DB_PASSWORD=${DBPASS}|" \
        -e "s|^MAIL_FROM_ADDRESS=.*|MAIL_FROM_ADDRESS=\"rastreo@rastreo.test\"|" \
        .env
    verde "Creado .env para uso local."
else
    if grep -q '^APP_ENV=production' .env; then
        rojo "Tu .env dice APP_ENV=production. Este script es solo para probar en tu computadora."
        exit 1
    fi
    if ! grep -q '^DB_CONNECTION=mysql' .env; then
        rojo "Tu .env no usa MySQL (DB_CONNECTION). Renómbralo (mv .env .env.viejo) y corre otra vez este script."
        exit 1
    fi
    verde "Ya existe .env; se usa tal cual."
fi

# --- 3. Contenedores ---------------------------------------------------------
paso "Construyendo y levantando los contenedores (la primera vez tarda varios minutos)"
if [[ $REINICIAR == 1 ]]; then
    amarillo "Borrando la base de datos local (--reiniciar)…"
    docker compose down -v --remove-orphans
fi
docker compose up -d --build

app() { docker compose exec -T -u www-data app "$@"; }

# Las dependencias solo se instalan cuando cambian (o faltan): así volver a encender es rápido y no se descarga
# nada de nuevo. Cada carpeta guarda una "huella" de lo que se instaló; si la huella no cambió, se salta el paso.
huella() { cat "$@" 2>/dev/null | sha256sum | cut -c1-16; }
huella_fuentes() { find resources vite.config.js package.json package-lock.json -type f -print0 2>/dev/null | sort -z | xargs -0 cat 2>/dev/null | sha256sum | cut -c1-16; }

paso "Dependencias de PHP (composer)"
HUELLA_PHP="$(huella composer.json composer.lock)"
if [[ -f vendor/autoload.php && "$(cat vendor/.huella 2>/dev/null)" == "$HUELLA_PHP" ]]; then
    verde "Sin cambios; no se instala nada."
else
    app composer install --no-interaction --prefer-dist
    echo "$HUELLA_PHP" > vendor/.huella
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    app php artisan key:generate --force
fi

paso "Estilos y JavaScript (npm)"
HUELLA_NPM="$(huella package.json package-lock.json)"
HUELLA_FUENTES="$(huella_fuentes)"
if [[ -d node_modules && "$(cat node_modules/.huella 2>/dev/null)" == "$HUELLA_NPM" ]]; then
    if [[ -f public/build/manifest.json && "$(cat public/build/.huella 2>/dev/null)" == "$HUELLA_FUENTES" ]]; then
        verde "Sin cambios; no se compila nada."
    else
        docker compose run --rm node npm run build
        echo "$HUELLA_FUENTES" > public/build/.huella
    fi
else
    docker compose run --rm node sh -c "npm ci --no-audit --no-fund && npm run build"
    echo "$HUELLA_NPM" > node_modules/.huella
    echo "$HUELLA_FUENTES" > public/build/.huella
fi

paso "Esperando a la base de datos"
for i in $(seq 1 60); do
    if app php artisan db:show >/dev/null 2>&1; then
        verde "Base de datos lista."
        break
    fi
    [[ $i == 60 ]] && { rojo "La base de datos no respondió. Revisa:  docker compose logs mysql"; exit 1; }
    sleep 2
done

paso "Creando las tablas"
app php artisan migrate --force

paso "Cargando datos y usuarios de prueba"
app php artisan rastreo:demo \
    --tienda="http://host.docker.internal:${TIENDA_PORT}" \
    --rastreo="http://host.docker.internal:${PORT}" "${NUEVAS[@]}"

# --- 4. Conectar la tienda ---------------------------------------------------
paso "Conectando la tienda"
CONEXION="storage/app/private/conexion-tienda.env"
TIENDA="${TIENDA:-}"
if [[ -z "$TIENDA" ]]; then
    for d in ../Store ../store "$HOME/Store" "$HOME/store"; do
        [[ -f "$d/artisan" && -f "$d/.env" ]] && { TIENDA="$d"; break; }
    done
fi

TIENDA_OK=0
if [[ -z "$TIENDA" || ! -f "$TIENDA/.env" ]]; then
    amarillo "No encontré la tienda (con su .env). Primero corre ./probar-local.sh en la tienda,"
    amarillo "o copia a mano estas líneas al .env de la tienda:"
    cat "$CONEXION"
elif grep -q '^APP_ENV=production' "$TIENDA/.env"; then
    amarillo "El .env de la tienda en $TIENDA dice APP_ENV=production: no lo toco. Copia a mano:"
    cat "$CONEXION"
else
    [[ -f "$TIENDA/.env.antes-de-rastreo" ]] || cp "$TIENDA/.env" "$TIENDA/.env.antes-de-rastreo"
    while IFS='=' read -r key value; do
        [[ -z "$key" ]] && continue
        if grep -q "^${key}=" "$TIENDA/.env"; then
            sed -i "s|^${key}=.*|${key}=${value}|" "$TIENDA/.env"
        else
            printf '%s=%s\n' "$key" "$value" >>"$TIENDA/.env"
        fi
    done <"$CONEXION"
    verde "Listo: el .env de la tienda ($TIENDA) ya apunta a Rastreo (copia del anterior en .env.antes-de-rastreo)."
    TIENDA_OK=1
    if ! grep -q 'host.docker.internal' "$TIENDA/compose.yaml" 2>/dev/null; then
        amarillo "Tu copia de la tienda es vieja y su contenedor no ve a Rastreo. Actualízala:"
        amarillo "  cd $TIENDA && git pull && ./probar-local.sh"
    elif (cd "$TIENDA" && docker compose ps --status running --services 2>/dev/null | grep -qx app); then
        # Recrea el contenedor por si se acaba de agregar host.docker.internal, y limpia la configuración en caché.
        (cd "$TIENDA" && HOST_UID="$HOST_UID" HOST_GID="$HOST_GID" docker compose up -d app >/dev/null 2>&1 \
            && docker compose exec -T app php artisan config:clear >/dev/null) \
            && verde "La tienda ya está usando la conexión nueva." \
            || amarillo "Reinicia la tienda para que tome la conexión:  cd $TIENDA && ./probar-local.sh"
    else
        amarillo "La tienda está apagada. Enciéndela con:  cd $TIENDA && ./probar-local.sh"
    fi
fi

cat <<TXT

$(verde "¡Listo! Rastreo está corriendo en tu computadora.")

  Seguimiento público:   http://localhost:${PORT}/seguimiento
  Panel (entrar):        http://localhost:${PORT}/entrar
  Correos de Rastreo:    http://localhost:8026   (no salen a internet)
  Base de datos:         localhost:${FORWARD_DB_PORT:-3308}, base "rastreo", usuario "rastreo",
                         contraseña en DB_PASSWORD de tu archivo .env
TXT
if [[ $TIENDA_OK == 1 ]]; then
    cat <<TXT
  Tienda conectada:      http://localhost:${TIENDA_PORT}  (en Rastreo: Tiendas conectadas)
TXT
fi
cat <<TXT

  Apagar:            docker compose stop
  Volver a encender: ./probar-local.sh
  Borrar todo:       ./probar-local.sh --reiniciar
  Contraseñas nuevas: ./probar-local.sh --nuevas-contrasenas

Guía paso a paso (con la prueba completa tienda → Rastreo): docs/PROBAR-EN-LOCAL.md
TXT
