#!/bin/bash
# -o pipefail: a failing command inside a pipe also stops the script
set -eo pipefail

# Settings come from environment variables (see compose.yaml).
# If .env gave no APP_KEY, make a temporary one for this run so the app
# still starts. Set a real one in .env for anything beyond a local demo.
if [ -z "$APP_KEY" ]; then
    export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
    echo "APP_KEY was empty, generated a temporary one for this run."
fi

php artisan package:discover --ansi
php artisan config:clear

# Create or update the database tables (MySQL is already healthy, see compose.yaml)
php artisan migrate --force

# Optionally load the 5 sample assets, but only into an empty table
if [ "$SEED_DEMO_DATA" = "true" ]; then
    COUNT=$(php artisan tinker --execute="echo App\Models\Asset::count();" | tail -n 1)
    if [ "$COUNT" = "0" ]; then
        php artisan db:seed --class=AssetSeeder --force
    fi
fi

# Hand over to the main command (Apache)
exec "$@"
