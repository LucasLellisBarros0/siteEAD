#!/bin/sh
set -e

echo "[entrypoint] Aguardando o banco de dados..."
until php artisan migrate:status >/dev/null 2>&1; do
    sleep 2
done
echo "[entrypoint] Banco disponível."

# Migrations, import e cache só rodam no container "app" (php-fpm) — queue/scheduler
# reaproveitam a mesma imagem só para rodar `queue:work`/`schedule:work`, e não devem
# correr migrate/legacy:import em paralelo com ele.
if [ "$1" = "php-fpm" ]; then
    php artisan migrate --force

    if [ "${IMPORT_LEGACY_DATA:-false}" = "true" ]; then
        echo "[entrypoint] IMPORT_LEGACY_DATA=true — importando dados das bases legadas..."
        php artisan legacy:import || echo "[entrypoint] legacy:import falhou — siga manualmente, não é fatal para o boot."
    fi

    php artisan storage:link --force >/dev/null 2>&1 || true

    if [ "$APP_ENV" = "production" ]; then
        php artisan config:cache
        php artisan route:cache
        php artisan view:cache
    fi
fi

exec "$@"
