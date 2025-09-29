# 🚀 Guide de Déploiement AWS - BoutiqueConnect CI

## Architecture de Déploiement AWS

```
Internet Gateway
    ↓
Application Load Balancer (ALB)
    ↓
Auto Scaling Group (2 AZ)
    ↓
EC2 Instances (t3.medium)
    ↓
RDS MySQL (Multi-AZ)
    ↓
S3 Bucket (Static Files)
```

## 1. Préparation des Services AWS

### 1.1 Création du VPC et Networking

```bash
# Créer un VPC
aws ec2 create-vpc --cidr-block 10.0.0.0/16 --tag-specifications 'ResourceType=vpc,Tags=[{Key=Name,Value=boutiqueconnect-vpc}]'

# Créer les subnets publics (2 AZ)
aws ec2 create-subnet --vpc-id vpc-xxxxx --cidr-block 10.0.1.0/24 --availability-zone us-east-1a --tag-specifications 'ResourceType=subnet,Tags=[{Key=Name,Value=public-subnet-1a}]'
aws ec2 create-subnet --vpc-id vpc-xxxxx --cidr-block 10.0.2.0/24 --availability-zone us-east-1b --tag-specifications 'ResourceType=subnet,Tags=[{Key=Name,Value=public-subnet-1b}]'

# Créer les subnets privés pour RDS
aws ec2 create-subnet --vpc-id vpc-xxxxx --cidr-block 10.0.3.0/24 --availability-zone us-east-1a --tag-specifications 'ResourceType=subnet,Tags=[{Key=Name,Value=private-subnet-1a}]'
aws ec2 create-subnet --vpc-id vpc-xxxxx --cidr-block 10.0.4.0/24 --availability-zone us-east-1b --tag-specifications 'ResourceType=subnet,Tags=[{Key=Name,Value=private-subnet-1b}]'
```

### 1.2 Configuration de la Base de Données RDS

```bash
# Créer un DB subnet group
aws rds create-db-subnet-group \
    --db-subnet-group-name boutiqueconnect-subnet-group \
    --db-subnet-group-description "Subnet group for BoutiqueConnect DB" \
    --subnet-ids subnet-xxxxx subnet-yyyyy

# Créer l'instance RDS MySQL
aws rds create-db-instance \
    --db-instance-identifier boutiqueconnect-db \
    --db-instance-class db.t3.micro \
    --engine mysql \
    --engine-version 8.0.35 \
    --allocated-storage 20 \
    --storage-type gp2 \
    --db-name boutiqueconnect_prod \
    --master-username admin \
    --master-user-password SecurePassword123! \
    --vpc-security-group-ids sg-xxxxx \
    --db-subnet-group-name boutiqueconnect-subnet-group \
    --backup-retention-period 7 \
    --storage-encrypted \
    --no-multi-az \
    --no-publicly-accessible
```

### 1.3 Configuration S3 pour le Stockage

```bash
# Créer le bucket S3
aws s3api create-bucket \
    --bucket boutiqueconnect-storage-prod \
    --region us-east-1

# Configurer la politique du bucket
aws s3api put-bucket-policy \
    --bucket boutiqueconnect-storage-prod \
    --policy file://s3-bucket-policy.json

# Activer le versioning
aws s3api put-bucket-versioning \
    --bucket boutiqueconnect-storage-prod \
    --versioning-configuration Status=Enabled
```

## 2. Configuration EC2 et Auto Scaling

### 2.1 Création du Launch Template

```bash
# Créer un launch template
aws ec2 create-launch-template \
    --launch-template-name boutiqueconnect-template \
    --launch-template-data file://launch-template.json
```

**Fichier launch-template.json:**
```json
{
  "ImageId": "ami-0abcdef1234567890",
  "InstanceType": "t3.medium",
  "SecurityGroupIds": ["sg-xxxxx"],
  "IamInstanceProfile": {
    "Name": "EC2-S3-Role"
  },
  "UserData": "IyEvYmluL2Jhc2gKYXB0LWdldCB1cGRhdGUKYXB0LWdldCBpbnN0YWxsIC15IHBocDguMi1mcG0gbmdpbngK...",
  "TagSpecifications": [
    {
      "ResourceType": "instance",
      "Tags": [
        {
          "Key": "Name",
          "Value": "BoutiqueConnect-Instance"
        }
      ]
    }
  ]
}
```

### 2.2 Script UserData pour EC2

```bash
#!/bin/bash

# Update system
apt-get update && apt-get upgrade -y

# Install PHP 8.2 and extensions
apt-get install -y software-properties-common
add-apt-repository ppa:ondrej/php -y
apt-get update

apt-get install -y \
    php8.2 \
    php8.2-fpm \
    php8.2-mysql \
    php8.2-xml \
    php8.2-mbstring \
    php8.2-curl \
    php8.2-zip \
    php8.2-gd \
    php8.2-bcmath \
    nginx \
    git \
    unzip \
    supervisor \
    awscli

# Install Composer
curl -sS https://getcomposer.org/installer | php
mv composer.phar /usr/local/bin/composer
chmod +x /usr/local/bin/composer

# Create application directory
mkdir -p /var/www/boutiqueconnect
cd /var/www/boutiqueconnect

# Clone application from GitHub
git clone https://github.com/GOLITI/boutiqueconnect.git .

# Install dependencies
composer install --optimize-autoloader --no-dev

# Configure environment
cp .env.example .env
php artisan key:generate

# Set permissions
chown -R www-data:www-data /var/www/boutiqueconnect
chmod -R 755 storage bootstrap/cache

# Configure Nginx
cp nginx.conf /etc/nginx/sites-available/default
systemctl restart nginx

# Configure PHP-FPM
systemctl enable php8.2-fpm
systemctl start php8.2-fpm

# Run optimization script
./optimize-production.sh

# Start services
systemctl enable nginx
systemctl enable php8.2-fpm
systemctl restart nginx
systemctl restart php8.2-fpm
```

## 3. Configuration du Load Balancer

### 3.1 Application Load Balancer

```bash
# Créer l'ALB
aws elbv2 create-load-balancer \
    --name boutiqueconnect-alb \
    --subnets subnet-xxxxx subnet-yyyyy \
    --security-groups sg-xxxxx \
    --scheme internet-facing \
    --type application \
    --ip-address-type ipv4

# Créer le target group
aws elbv2 create-target-group \
    --name boutiqueconnect-targets \
    --protocol HTTP \
    --port 80 \
    --vpc-id vpc-xxxxx \
    --health-check-enabled \
    --health-check-path /login \
    --health-check-protocol HTTP \
    --health-check-interval-seconds 30 \
    --health-check-timeout-seconds 5 \
    --healthy-threshold-count 2 \
    --unhealthy-threshold-count 3

# Créer le listener
aws elbv2 create-listener \
    --load-balancer-arn arn:aws:elasticloadbalancing:us-east-1:account:loadbalancer/app/boutiqueconnect-alb/xxxxx \
    --protocol HTTP \
    --port 80 \
    --default-actions Type=forward,TargetGroupArn=arn:aws:elasticloadbalancing:us-east-1:account:targetgroup/boutiqueconnect-targets/xxxxx
```

## 4. Configuration SSL avec ACM

```bash
# Demander un certificat SSL
aws acm request-certificate \
    --domain-name boutiqueconnect.com \
    --subject-alternative-names www.boutiqueconnect.com \
    --validation-method DNS

# Ajouter un listener HTTPS
aws elbv2 create-listener \
    --load-balancer-arn arn:aws:elasticloadbalancing:us-east-1:account:loadbalancer/app/boutiqueconnect-alb/xxxxx \
    --protocol HTTPS \
    --port 443 \
    --certificates CertificateArn=arn:aws:acm:us-east-1:account:certificate/xxxxx \
    --default-actions Type=forward,TargetGroupArn=arn:aws:elasticloadbalancing:us-east-1:account:targetgroup/boutiqueconnect-targets/xxxxx
```

## 5. Auto Scaling Configuration

```bash
# Créer l'Auto Scaling Group
aws autoscaling create-auto-scaling-group \
    --auto-scaling-group-name boutiqueconnect-asg \
    --launch-template LaunchTemplateName=boutiqueconnect-template,Version='$Latest' \
    --min-size 1 \
    --max-size 4 \
    --desired-capacity 2 \
    --target-group-arns arn:aws:elasticloadbalancing:us-east-1:account:targetgroup/boutiqueconnect-targets/xxxxx \
    --vpc-zone-identifier "subnet-xxxxx,subnet-yyyyy" \
    --health-check-type ELB \
    --health-check-grace-period 300

# Créer une scaling policy
aws autoscaling put-scaling-policy \
    --auto-scaling-group-name boutiqueconnect-asg \
    --policy-name scale-up \
    --policy-type TargetTrackingScaling \
    --target-tracking-configuration file://scaling-policy.json
```

## 6. Monitoring avec CloudWatch

```bash
# Créer des alarmes CloudWatch
aws cloudwatch put-metric-alarm \
    --alarm-name "boutiqueconnect-high-cpu" \
    --alarm-description "High CPU utilization" \
    --metric-name CPUUtilization \
    --namespace AWS/EC2 \
    --statistic Average \
    --period 300 \
    --threshold 80 \
    --comparison-operator GreaterThanThreshold \
    --evaluation-periods 2

# Configurer les logs CloudWatch
aws logs create-log-group --log-group-name /aws/ec2/boutiqueconnect
```

## 7. Variables d'Environnement Production

```env
APP_NAME="BoutiqueConnect CI"
APP_ENV=production
APP_KEY=base64:generated-key-here
APP_DEBUG=false
APP_URL=https://boutiqueconnect.com

DB_CONNECTION=mysql
DB_HOST=boutiqueconnect-db.cluster-xxxxx.us-east-1.rds.amazonaws.com
DB_PORT=3306
DB_DATABASE=boutiqueconnect_prod
DB_USERNAME=admin
DB_PASSWORD=SecurePassword123!

FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=AKIA...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=boutiqueconnect-storage-prod

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

REDIS_HOST=boutiqueconnect-cache.xxxxx.cache.amazonaws.com
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=ses
MAIL_FROM_ADDRESS=noreply@boutiqueconnect.com
MAIL_FROM_NAME="BoutiqueConnect CI"
```

## 8. Déploiement et Mise en Production

```bash
# Sur votre machine locale
git tag -a v1.0.0 -m "Production release v1.0.0"
git push origin v1.0.0

# Sur les instances EC2 (via CodeDeploy ou manuellement)
cd /var/www/boutiqueconnect
git pull origin main
composer install --optimize-autoloader --no-dev
php artisan migrate --force
./optimize-production.sh
sudo systemctl reload php8.2-fpm
```

## 9. Coûts Estimés AWS (par mois)

- **EC2 (2x t3.medium)**: ~$60
- **RDS (db.t3.micro)**: ~$15
- **ALB**: ~$20
- **S3 (100GB)**: ~$3
- **Data Transfer**: ~$10
- **Total mensuel**: ~$108

## 10. Commandes de Maintenance

```bash
# Backup de la base de données
mysqldump -h $DB_HOST -u $DB_USERNAME -p$DB_PASSWORD $DB_DATABASE > backup_$(date +%Y%m%d).sql

# Mise à jour de l'application
cd /var/www/boutiqueconnect
git pull origin main
composer install --optimize-autoloader --no-dev
php artisan migrate
./optimize-production.sh

# Monitoring des logs
tail -f /var/log/nginx/access.log
tail -f /var/www/boutiqueconnect/storage/logs/laravel.log
```

Cette configuration AWS offre une solution scalable, sécurisée et performante pour BoutiqueConnect CI.