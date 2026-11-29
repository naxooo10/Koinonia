#!/bin/sh
set -eu
port=${PORT:-80}
case "$port" in *[!0-9]*|'') exit 64 ;; esac
[ "$port" -ge 1 ] && [ "$port" -le 65535 ] || exit 64
printf 'Listen %s\n' "$port" > /etc/apache2/ports.conf
sed -Ei "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf
touch storage/framework/instance-start
exec apache2-foreground
