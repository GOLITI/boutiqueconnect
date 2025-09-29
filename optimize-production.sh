#!/bin/bash

# Script d'optimisation pour la production - BoutiqueConnect CI
# Usage: ./optimize-production.sh

echo "🚀 Optimisation de BoutiqueConnect pour la production..."

# 1. Installation des dépendances optimisées
echo "📦 Installation des dépendances..."
composer install --optimize-autoloader --no-dev --no-interaction

# 2. Génération de la clé d'application si nécessaire
echo "🔑 Génération de la clé d'application..."
php artisan key:generate --force

# 3. Migration de la base de données
echo "🗄️ Migration de la base de données..."
php artisan migrate --force

# 4. Cache des configurations
echo "⚡ Mise en cache des configurations..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Lien symbolique pour le stockage
echo "🔗 Création du lien de stockage..."
php artisan storage:link

# 6. Nettoyage des caches de développement
echo "🧹 Nettoyage des caches..."
php artisan cache:clear
php artisan view:clear

# 7. Optimisation Composer
echo "🎯 Optimisation de l'autoloader..."
composer dump-autoload --optimize

# 8. Configuration des permissions
echo "🔒 Configuration des permissions..."
chmod -R 755 storage
chmod -R 755 bootstrap/cache
chown -R www-data:www-data storage
chown -R www-data:www-data bootstrap/cache

# 9. Build des assets (si Node.js est disponible)
if command -v npm &> /dev/null; then
    echo "🎨 Build des assets frontend..."
    npm ci --only=production
    npm run build
fi

echo "✅ Optimisation terminée ! L'application est prête pour la production."
echo "🌐 N'oubliez pas de configurer votre serveur web (Nginx/Apache)"
echo "🔒 Vérifiez que les variables d'environnement sont correctement configurées"