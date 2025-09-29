#!/bin/bash
# docker-entrypoint.sh - Script d'entrée pour le container Heroku

set -e

# Attendre que la base de données soit disponible
echo "⏳ Attente de la base de données..."
while ! nc -z $(echo $DATABASE_URL | sed 's/.*@\([^:]*\):\([^/]*\).*/\1/') $(echo $DATABASE_URL | sed 's/.*@\([^:]*\):\([^/]*\).*/\2/') 2>/dev/null; do
    sleep 1
done

echo "✅ Base de données disponible"

# Exécuter les migrations si nécessaire
if [ "$RUN_MIGRATIONS" = "true" ]; then
    echo "🗄️ Exécution des migrations..."
    php artisan migrate --force
fi

# Optimisations Laravel pour la production
echo "⚡ Optimisation de l'application..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Créer le lien de stockage
php artisan storage:link || echo "⚠️ Lien de stockage déjà existant"

# Démarrer Apache
echo "🚀 Démarrage du serveur web..."
exec "$@"