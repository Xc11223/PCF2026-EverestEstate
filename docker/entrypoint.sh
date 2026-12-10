#!/bin/sh
set -eu

cd /var/www/html
chown -R www-data:www-data storage bootstrap/cache

if [ -z "${APP_KEY:-}" ]; then
    key_file=storage/app/docker-app-key

    if [ -s "$key_file" ]; then
        APP_KEY="$(cat "$key_file")"
    else
        APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
        printf '%s' "$APP_KEY" > "$key_file"
        chmod 600 "$key_file"
    fi

    export APP_KEY
fi

php artisan migrate --force

user_count="$(php -r '$pdo = new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); echo $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();')"

if [ "$user_count" -eq 0 ]; then
    php artisan db:seed --force
fi

exec "$@"
