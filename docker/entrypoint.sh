#!/bin/sh
set -eu

data_dir=/var/lib/his
umask 077
install -d -o www-data -g www-data -m 750 "$data_dir"
install -d -m 700 "$data_dir/tls"

if [ ! -s "$data_dir/app.key" ]; then
    php -r 'echo "base64:".base64_encode(random_bytes(32)), PHP_EOL;' > "$data_dir/app.key"
fi
export APP_KEY="$(cat "$data_dir/app.key")"

if [ ! -s "$data_dir/tls/local.key" ] || [ ! -s "$data_dir/tls/local.crt" ]; then
    openssl req -x509 -newkey rsa:2048 -nodes -days 365 \
        -subj '/CN=localhost' -addext 'subjectAltName=DNS:localhost,IP:127.0.0.1' \
        -addext 'basicConstraints=critical,CA:FALSE' \
        -keyout "$data_dir/tls/local.key" -out "$data_dir/tls/local.crt" 2>/dev/null
fi

touch "$DB_DATABASE"
chown www-data:www-data "$DB_DATABASE"
runuser --preserve-environment -u www-data -- php artisan migrate --force --seed

umask 022
exec "$@"
