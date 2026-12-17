# Imagen de la DEMO PÚBLICA (Render u otro servicio con Docker). No es para un Rastreo real:
# usa SQLite dentro del contenedor y vuelve a cargar los datos de muestra en cada arranque.

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json vite.config.js ./
RUN npm ci --no-audit --no-fund
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM dunglas/frankenphp:1-php8.4
RUN install-php-extensions intl zip gd bcmath pdo_sqlite opcache
# La imagen trae frankenphp con la capacidad cap_net_bind_service (para usar el puerto 80 sin root). Render no
# permite capacidades extra y el binario no arranca ("Operation not permitted"); aquí usamos el puerto $PORT, así
# que no hace falta.
RUN setcap -r /usr/local/bin/frankenphp 2>/dev/null \
    || (apt-get update && apt-get install -y --no-install-recommends libcap2-bin && setcap -r /usr/local/bin/frankenphp \
        && rm -rf /var/lib/apt/lists/*)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
    && cp .env.example .env \
    && chmod +x docker/demo/start.sh

ENV APP_ENV=production \
    APP_DEBUG=false \
    RASTREO_DEMO_PUBLIC=true \
    TRUSTED_PROXIES=* \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/database/demo.sqlite \
    QUEUE_CONNECTION=sync \
    MAIL_MAILER=log \
    LOG_CHANNEL=stderr \
    SERVER_NAME=:8080 \
    PORT=8080

EXPOSE 8080
CMD ["docker/demo/start.sh"]
