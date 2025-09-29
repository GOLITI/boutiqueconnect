# Configuration de déploiement Azure pour BoutiqueConnect CI

## Services Azure utilisés
- App Service (Plan B1)
- Azure Database for MySQL (B_Gen5_1)
- Blob Storage (Hot tier)
- Azure CDN
- Application Gateway
- Azure Monitor

## Configuration App Service
### Plan: Basic B1
- vCPU: 1
- RAM: 1.75 GB
- Storage: 10 GB
- OS: Linux (PHP 8.2)

## Configuration Azure Database for MySQL
### SKU: B_Gen5_1
- vCores: 1
- RAM: 2 GB
- Storage: 20 GB
- Backup retention: 7 jours

## Variables d'environnement Production Azure
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://boutiqueconnect.azurewebsites.net

DB_CONNECTION=mysql
DB_HOST=boutiqueconnect-db.mysql.database.azure.com
DB_PORT=3306
DB_DATABASE=boutiqueconnect_prod
DB_USERNAME=adminuser@boutiqueconnect-db
DB_PASSWORD=SecurePassword123!

FILESYSTEM_DISK=azure
AZURE_STORAGE_NAME=boutiqueconnectfiles
AZURE_STORAGE_KEY=...
AZURE_STORAGE_CONTAINER=uploads
```

## Fichier de déploiement (.deployment)
```ini
[config]
command = deploy.sh
```

## Script de déploiement (deploy.sh)
```bash
#!/bin/bash
composer install --optimize-autoloader --no-dev
php artisan key:generate
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```