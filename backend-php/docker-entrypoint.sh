#!/bin/sh
# Create the schema and seed the flow catalog (idempotent), then start Apache.
set -e
php /var/www/app/database/seed.php
exec "$@"
