#!/bin/sh
set -eu

if [ "${1:-}" != apache2-foreground ]; then
    exec "$@"
fi

case "${PORT:-}" in
    ''|*[!0-9]*) echo 'PORT debe ser un número entre 1 y 65535.' >&2; exit 1 ;;
esac
if [ "$PORT" -lt 1 ] || [ "$PORT" -gt 65535 ]; then
    echo 'PORT debe ser un número entre 1 y 65535.' >&2
    exit 1
fi

php -r '
    $key = getenv("APP_KEY") ?: "";
    $url = filter_var(getenv("APP_URL"), FILTER_VALIDATE_URL);
    if (getenv("APP_ENV") !== "production" || getenv("APP_DEBUG") !== "false"
        || getenv("SESSION_SECURE_COOKIE") !== "true"
        || ! str_starts_with($key, "base64:") || strlen(base64_decode(substr($key, 7), true) ?: "") !== 32
        || ! $url || parse_url($url, PHP_URL_SCHEME) !== "https") {
        fwrite(STDERR, "Configure APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true, APP_KEY válida y APP_URL HTTPS.\n");
        exit(1);
    }
'

# Railway monta el volumen después de construir la imagen.
install -d -o www-data -g www-data -m 0755 storage/app/public
install -d -o www-data -g www-data -m 0775 bootstrap/cache \
    storage/app/private storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs

runuser -u www-data -- php artisan config:cache --no-interaction
exec docker-php-entrypoint "$@"
