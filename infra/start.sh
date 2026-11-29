#!/bin/sh
set -eu
port=${PORT:-80}
case "$port" in *[!0-9]*|'') exit 64 ;; esac
[ "$port" -ge 1 ] && [ "$port" -le 65535 ] || exit 64
printf 'Listen %s\n' "$port" > /etc/apache2/ports.conf
sed -Ei "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf
touch storage/framework/instance-start

# En planes sin Pre-Deploy Command ni Shell (Render Free), prepara las bases al arrancar.
# Las tres órdenes son idempotentes: repetirlas no duplica tablas, índices ni la cuenta inicial.
if [ "${KOINONIA_PREPARAR_AL_ARRANCAR:-0}" = "1" ]; then
    php artisan migrate --database=mysql --force
    php artisan mongodb:indices
    php artisan db:seed --force
fi

exec apache2-foreground
