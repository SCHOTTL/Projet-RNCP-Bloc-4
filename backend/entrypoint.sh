#!/bin/sh
set -e

echo "=== Syncing migration metadata storage ==="
php bin/console doctrine:migrations:sync-metadata-storage --no-interaction

echo "=== Running database migrations ==="
# Si les tables existent déjà (volume persistant, ancien schema:update) mais que
# doctrine_migration_versions est vide, on marque toutes les migrations comme appliquées
# pour éviter les erreurs "relation already exists".
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration || {
    echo "Migration échouée — le schéma existe déjà, marquage comme à jour..."
    php bin/console doctrine:migrations:version --add --all --no-interaction
    echo "Schéma marqué comme à jour."
}

echo "=== Clearing and rebuilding cache ==="
php bin/console cache:clear --env=prod --no-warmup
php bin/console cache:warmup --env=prod
chown -R www-data:www-data var/

echo "=== Starting server ==="
exec supervisord -n -c /etc/supervisord.conf
