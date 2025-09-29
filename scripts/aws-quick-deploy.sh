#!/bin/bash
# aws-qecho -e "${BLUE}🚀 Déploiement Express AWS - BoutiqueConnect CI${NC}"
echo "====================================================="

# Exécuter les tests avant le déploiement
echo -e "${YELLOW}🧪 Exécution des tests avant déploiement...${NC}"
if [ -f "./scripts/simple-test.sh" ]; then
    ./scripts/simple-test.sh
    if [ $? -ne 0 ]; then
        echo -e "${RED}❌ Les tests ont échoué. Déploiement annulé.${NC}"
        exit 1
    fi
    echo -e "${GREEN}✅ Tous les tests sont passés. Déploiement autorisé.${NC}"
else
    echo -e "${YELLOW}⚠️ Script de test non trouvé. Déploiement sans tests.${NC}"
fi

# Vérifier si AWS CLI est configuré-deploy.sh - Déploiement AWS Express pour BoutiqueConnect CI

set -e

# Couleurs pour l'affichage
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Variables de configuration
REGION="us-east-1"
APP_NAME="boutiqueconnect"
DB_PASSWORD="$(openssl rand -base64 32 | tr -d '/+' | head -c 16)"
BUCKET_SUFFIX="$(date +%s)"
KEY_PAIR_NAME="boutiqueconnect-key"

echo -e "${BLUE}🚀 Déploiement Express AWS - BoutiqueConnect CI${NC}"
echo "=================================================="

# Vérifier si AWS CLI est configuré
if ! aws sts get-caller-identity &> /dev/null; then
    echo -e "${RED}❌ AWS CLI non configuré. Exécutez 'aws configure' d'abord.${NC}"
    exit 1
fi

echo -e "${GREEN}✅ AWS CLI configuré${NC}"

echo -e "${YELLOW}📋 Configuration du déploiement:${NC}"
echo "- Région: $REGION"
echo "- Application: $APP_NAME"
echo "- DB Password: [GÉNÉRÉ AUTOMATIQUEMENT]"
echo "- Bucket S3: $APP_NAME-storage-$BUCKET_SUFFIX"

# Demander confirmation
read -p "Continuer avec ces paramètres? (y/N): " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    echo "Déploiement annulé."
    exit 1
fi

# 1. Créer une Key Pair pour EC2 (si elle n'existe pas)
echo -e "${BLUE}🔑 Vérification de la Key Pair...${NC}"
if ! aws ec2 describe-key-pairs --key-names $KEY_PAIR_NAME --region $REGION &> /dev/null; then
    aws ec2 create-key-pair \
        --key-name $KEY_PAIR_NAME \
        --query 'KeyMaterial' \
        --output text \
        --region $REGION > $KEY_PAIR_NAME.pem
    chmod 400 $KEY_PAIR_NAME.pem
    echo -e "${GREEN}✅ Key Pair créée: $KEY_PAIR_NAME.pem${NC}"
else
    echo -e "${GREEN}✅ Key Pair existante trouvée${NC}"
fi

# 2. Créer un Security Group
echo -e "${BLUE}🔒 Création du Security Group...${NC}"
SG_ID=$(aws ec2 create-security-group \
    --group-name $APP_NAME-sg \
    --description "Security group for BoutiqueConnect" \
    --region $REGION \
    --query 'GroupId' \
    --output text 2>/dev/null || \
    aws ec2 describe-security-groups \
        --group-names $APP_NAME-sg \
        --region $REGION \
        --query 'SecurityGroups[0].GroupId' \
        --output text)

# Autoriser HTTP, HTTPS et SSH
aws ec2 authorize-security-group-ingress \
    --group-id $SG_ID \
    --protocol tcp \
    --port 80 \
    --cidr 0.0.0.0/0 \
    --region $REGION &> /dev/null || true

aws ec2 authorize-security-group-ingress \
    --group-id $SG_ID \
    --protocol tcp \
    --port 443 \
    --cidr 0.0.0.0/0 \
    --region $REGION &> /dev/null || true

aws ec2 authorize-security-group-ingress \
    --group-id $SG_ID \
    --protocol tcp \
    --port 22 \
    --cidr 0.0.0.0/0 \
    --region $REGION &> /dev/null || true

echo -e "${GREEN}✅ Security Group créé: $SG_ID${NC}"

# 3. Créer le bucket S3
echo -e "${BLUE}📦 Création du bucket S3...${NC}"
BUCKET_NAME="$APP_NAME-storage-$BUCKET_SUFFIX"
aws s3api create-bucket \
    --bucket $BUCKET_NAME \
    --region $REGION || {
    echo -e "${YELLOW}⚠️  Bucket existe peut-être déjà${NC}"
}

# Configurer la politique du bucket pour l'accès public des assets
cat > bucket-policy.json << EOF
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "PublicReadGetObject",
            "Effect": "Allow",
            "Principal": "*",
            "Action": "s3:GetObject",
            "Resource": "arn:aws:s3:::$BUCKET_NAME/public/*"
        }
    ]
}
EOF

aws s3api put-bucket-policy \
    --bucket $BUCKET_NAME \
    --policy file://bucket-policy.json

rm bucket-policy.json

echo -e "${GREEN}✅ Bucket S3 créé: $BUCKET_NAME${NC}"

# 4. Créer le User Data script pour EC2
cat > user-data.sh << 'EOF'
#!/bin/bash
apt-get update
apt-get install -y software-properties-common

# Ajouter le repository PHP 8.2
add-apt-repository ppa:ondrej/php -y
apt-get update

# Installer PHP 8.2 et les extensions
apt-get install -y php8.2 php8.2-fpm php8.2-mysql php8.2-xml php8.2-mbstring \
    php8.2-curl php8.2-zip php8.2-gd php8.2-bcmath nginx git unzip awscli

# Installer Composer
curl -sS https://getcomposer.org/installer | php
mv composer.phar /usr/local/bin/composer
chmod +x /usr/local/bin/composer

# Créer le répertoire de l'application
mkdir -p /var/www/boutiqueconnect
cd /var/www/boutiqueconnect

# Cloner l'application depuis GitHub
git clone https://github.com/GOLITI/boutiqueconnect.git .

# Installer les dépendances
composer install --optimize-autoloader --no-dev

# Configurer l'environnement
cp .env.example .env

# Définir les permissions
chown -R www-data:www-data /var/www/boutiqueconnect
chmod -R 755 storage bootstrap/cache

# Configurer Nginx
cp nginx.conf /etc/nginx/sites-available/default

# Démarrer les services
systemctl enable nginx php8.2-fpm
systemctl start nginx php8.2-fpm

# Créer un script d'optimisation
./optimize-production.sh
EOF

# 5. Créer l'instance EC2
echo -e "${BLUE}💻 Création de l'instance EC2...${NC}"

# Obtenir l'AMI Ubuntu 22.04 la plus récente
AMI_ID=$(aws ec2 describe-images \
    --owners 099720109477 \
    --filters "Name=name,Values=ubuntu/images/hvm-ssd/ubuntu-jammy-22.04-amd64-server-*" \
    --query 'Images|sort_by(@, &CreationDate)[-1].ImageId' \
    --output text \
    --region $REGION)

INSTANCE_ID=$(aws ec2 run-instances \
    --image-id $AMI_ID \
    --count 1 \
    --instance-type t3.medium \
    --key-name $KEY_PAIR_NAME \
    --security-group-ids $SG_ID \
    --user-data file://user-data.sh \
    --region $REGION \
    --tag-specifications "ResourceType=instance,Tags=[{Key=Name,Value=$APP_NAME-server}]" \
    --query 'Instances[0].InstanceId' \
    --output text)

rm user-data.sh

echo -e "${GREEN}✅ Instance EC2 créée: $INSTANCE_ID${NC}"

# 6. Créer la base de données RDS
echo -e "${BLUE}🗄️ Création de la base de données RDS...${NC}"

DB_IDENTIFIER="$APP_NAME-db"

# Créer un DB subnet group (nécessaire pour RDS)
aws rds create-db-subnet-group \
    --db-subnet-group-name $APP_NAME-subnet-group \
    --db-subnet-group-description "Subnet group for BoutiqueConnect" \
    --subnet-ids $(aws ec2 describe-subnets \
        --region $REGION \
        --query 'Subnets[0:2].SubnetId' \
        --output text | tr '\t' ' ') \
    --region $REGION &> /dev/null || true

# Créer l'instance RDS
DB_ENDPOINT=$(aws rds create-db-instance \
    --db-instance-identifier $DB_IDENTIFIER \
    --db-instance-class db.t3.micro \
    --engine mysql \
    --engine-version 8.0.35 \
    --master-username admin \
    --master-user-password "$DB_PASSWORD" \
    --allocated-storage 20 \
    --storage-type gp2 \
    --db-name boutiqueconnect_prod \
    --db-subnet-group-name $APP_NAME-subnet-group \
    --vpc-security-group-ids $SG_ID \
    --backup-retention-period 7 \
    --storage-encrypted \
    --region $REGION \
    --query 'DBInstance.Endpoint.Address' \
    --output text 2>/dev/null || \
    aws rds describe-db-instances \
        --db-instance-identifier $DB_IDENTIFIER \
        --region $REGION \
        --query 'DBInstances[0].Endpoint.Address' \
        --output text)

echo -e "${GREEN}✅ Base de données RDS créée${NC}"

# 7. Attendre que l'instance EC2 soit prête
echo -e "${YELLOW}⏳ Attente du démarrage de l'instance EC2...${NC}"
aws ec2 wait instance-running --instance-ids $INSTANCE_ID --region $REGION

# Obtenir l'IP publique
PUBLIC_IP=$(aws ec2 describe-instances \
    --instance-ids $INSTANCE_ID \
    --region $REGION \
    --query 'Reservations[0].Instances[0].PublicIpAddress' \
    --output text)

echo -e "${GREEN}✅ Instance EC2 démarrée: $PUBLIC_IP${NC}"

# 8. Créer le fichier de configuration
cat > deployment-info.txt << EOF
🚀 DÉPLOIEMENT AWS BOUTIQUECONNECT CI TERMINÉ
================================================

📊 RESSOURCES CRÉÉES:
- Instance EC2: $INSTANCE_ID
- IP Publique: $PUBLIC_IP
- Base de données: $DB_IDENTIFIER
- Bucket S3: $BUCKET_NAME
- Security Group: $SG_ID
- Key Pair: $KEY_PAIR_NAME.pem

🔗 URLS D'ACCÈS:
- Application: http://$PUBLIC_IP
- SSH: ssh -i $KEY_PAIR_NAME.pem ubuntu@$PUBLIC_IP

🗄️ BASE DE DONNÉES:
- Host: $DB_ENDPOINT
- Database: boutiqueconnect_prod
- Username: admin
- Password: $DB_PASSWORD

📦 STOCKAGE:
- Bucket S3: $BUCKET_NAME
- Region: $REGION

⚡ PROCHAINES ÉTAPES:
1. Attendre 5-10 minutes pour l'installation complète
2. Configurer le .env sur l'instance EC2
3. Configurer le domaine (optionnel)
4. Tester l'application

🔧 COMMANDES UTILES:
# Se connecter à l'instance
ssh -i $KEY_PAIR_NAME.pem ubuntu@$PUBLIC_IP

# Vérifier l'installation
sudo systemctl status nginx php8.2-fpm

# Consulter les logs
tail -f /var/www/boutiqueconnect/storage/logs/laravel.log

💰 COÛTS ESTIMÉS:
- Instance EC2 t3.medium: ~$30/mois
- RDS db.t3.micro: ~$15/mois
- Stockage S3: ~$3/mois
- Total: ~$48/mois

EOF

echo -e "${GREEN}🎉 DÉPLOIEMENT AWS TERMINÉ AVEC SUCCÈS !${NC}"
echo ""
cat deployment-info.txt

# Ouvrir automatiquement l'application dans le navigateur (optionnel)
if command -v xdg-open > /dev/null; then
    echo -e "${BLUE}🌐 Ouverture de l'application...${NC}"
    sleep 5
    xdg-open "http://$PUBLIC_IP"
fi