#!/bin/sh
# Container entrypoint: wait for MySQL, migrate, seed demo data once, run php-fpm.
set -e

echo "Waiting for database..."
until php bin/console doctrine:query:sql "SELECT 1" > /dev/null 2>&1; do
  sleep 2
done
echo "Database is up."

php bin/console doctrine:migrations:migrate --no-interaction

# Load demo fixtures ONLY on an empty database: never wipe existing data on restart.
if php bin/console dbal:run-sql "SELECT COUNT(*) AS c FROM dish" 2>/dev/null | grep -Eq '[1-9][0-9]*'; then
  echo "Database already seeded, skipping fixtures."
else
  echo "Empty database: loading demo fixtures..."
  php bin/console doctrine:fixtures:load --no-interaction
fi

exec "$@"
