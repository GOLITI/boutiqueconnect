# Configuration de déploiement AWS pour BoutiqueConnect CI

## Services AWS utilisés
- EC2 (Instance t3.medium avec Auto Scaling)
- RDS MySQL (db.t3.micro)
- S3 (Stockage des fichiers uploadés)
- CloudFront (CDN)
- Route 53 (DNS)
- Application Load Balancer
- CloudWatch (Monitoring)

## Configuration EC2
### Instance Type: t3.medium
- vCPU: 2
- RAM: 4 GB
- Storage: 20 GB GP2
- OS: Ubuntu 22.04 LTS

### User Data Script
```bash
#!/bin/bash
apt-get update
apt-get install -y php8.2 php8.2-fpm nginx mysql-client
apt-get install -y php8.2-mysql php8.2-xml php8.2-mbstring
apt-get install -y php8.2-curl php8.2-zip php8.2-gd
curl -sS https://getcomposer.org/installer | php
mv composer.phar /usr/local/bin/composer
chmod +x /usr/local/bin/composer
```

## Configuration RDS
### Engine: MySQL 8.0
- Instance class: db.t3.micro
- Storage: 20 GB GP2
- Multi-AZ: Non (pour économiser)
- Backup retention: 7 jours

## Variables d'environnement Production AWS
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://boutiqueconnect.com

DB_CONNECTION=mysql
DB_HOST=boutiqueconnect-db.cluster-xxxxx.eu-west-1.rds.amazonaws.com
DB_PORT=3306
DB_DATABASE=boutiqueconnect_prod
DB_USERNAME=admin
DB_PASSWORD=SecurePassword123!

FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=AKIA...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=eu-west-1
AWS_BUCKET=boutiqueconnect-storage
```

## Commandes de déploiement
```bash
# Sur EC2
git clone https://github.com/GOLITI/boutiqueconnect.git
cd boutiqueconnect
composer install --optimize-autoloader --no-dev
php artisan key:generate
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```