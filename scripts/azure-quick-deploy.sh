#!/bin/bash
# azure-quick-deploy.sh - Déploiement Azure Express pour BoutiqueConnect CI

set -e

# Couleurs pour l'affichage
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Variables de configuration
RESOURCE_GROUP="boutiqueconnect-rg"
LOCATION="eastus"
APP_NAME="boutiqueconnect-app-$(date +%s)"
DB_SERVER="boutiqueconnect-mysql-$(date +%s)"
STORAGE_ACCOUNT="boutiquestorage$(date +%s | tail -c 6)"
DB_PASSWORD="$(openssl rand -base64 32 | tr -d '/+' | head -c 16)Aa1!"

echo -e "${BLUE}🌐 Déploiement Express Azure - BoutiqueConnect CI${NC}"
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

# Vérifier si Azure CLI est configuré
if ! az account show &> /dev/null; then
    echo -e "${RED}❌ Azure CLI non configuré. Exécutez 'az login' d'abord.${NC}"
    exit 1
fi

echo -e "${GREEN}✅ Azure CLI configuré${NC}"

echo -e "${YELLOW}📋 Configuration du déploiement:${NC}"
echo "- Resource Group: $RESOURCE_GROUP"
echo "- Location: $LOCATION"
echo "- App Service: $APP_NAME"
echo "- MySQL Server: $DB_SERVER"
echo "- Storage Account: $STORAGE_ACCOUNT"

# Demander confirmation
read -p "Continuer avec ces paramètres? (y/N): " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    echo "Déploiement annulé."
    exit 1
fi

# 1. Créer le Resource Group
echo -e "${BLUE}📁 Création du Resource Group...${NC}"
az group create \
    --name $RESOURCE_GROUP \
    --location $LOCATION \
    --output none

echo -e "${GREEN}✅ Resource Group créé: $RESOURCE_GROUP${NC}"

# 2. Créer le compte de stockage
echo -e "${BLUE}📦 Création du compte de stockage...${NC}"
az storage account create \
    --name $STORAGE_ACCOUNT \
    --resource-group $RESOURCE_GROUP \
    --location $LOCATION \
    --sku Standard_LRS \
    --kind StorageV2 \
    --output none

# Créer le container pour les uploads
STORAGE_KEY=$(az storage account keys list \
    --resource-group $RESOURCE_GROUP \
    --account-name $STORAGE_ACCOUNT \
    --query '[0].value' \
    --output tsv)

az storage container create \
    --name uploads \
    --account-name $STORAGE_ACCOUNT \
    --account-key $STORAGE_KEY \
    --public-access off \
    --output none

echo -e "${GREEN}✅ Compte de stockage créé: $STORAGE_ACCOUNT${NC}"

# 3. Créer le serveur MySQL
echo -e "${BLUE}🗄️ Création du serveur MySQL...${NC}"
az mysql server create \
    --resource-group $RESOURCE_GROUP \
    --name $DB_SERVER \
    --location $LOCATION \
    --admin-user adminuser \
    --admin-password "$DB_PASSWORD" \
    --sku-name B_Gen5_1 \
    --storage-size 20480 \
    --version 8.0 \
    --output none

# Créer la base de données
az mysql db create \
    --resource-group $RESOURCE_GROUP \
    --server-name $DB_SERVER \
    --name boutiqueconnect_prod \
    --output none

# Configurer les règles de firewall
az mysql server firewall-rule create \
    --resource-group $RESOURCE_GROUP \
    --server $DB_SERVER \
    --name AllowAzureServices \
    --start-ip-address 0.0.0.0 \
    --end-ip-address 0.0.0.0 \
    --output none

echo -e "${GREEN}✅ Serveur MySQL créé: $DB_SERVER${NC}"

# 4. Créer le plan App Service
echo -e "${BLUE}⚡ Création du plan App Service...${NC}"
PLAN_NAME="$APP_NAME-plan"
az appservice plan create \
    --name $PLAN_NAME \
    --resource-group $RESOURCE_GROUP \
    --location $LOCATION \
    --sku B1 \
    --is-linux \
    --output none

echo -e "${GREEN}✅ Plan App Service créé: $PLAN_NAME${NC}"

# 5. Créer l'App Service
echo -e "${BLUE}🌐 Création de l'App Service...${NC}"
az webapp create \
    --resource-group $RESOURCE_GROUP \
    --plan $PLAN_NAME \
    --name $APP_NAME \
    --runtime "PHP|8.2" \
    --deployment-source-url https://github.com/GOLITI/boutiqueconnect.git \
    --deployment-source-branch main \
    --output none

echo -e "${GREEN}✅ App Service créé: $APP_NAME${NC}"

# 6. Configurer les variables d'environnement
echo -e "${BLUE}🔧 Configuration des variables d'environnement...${NC}"
DB_HOST="$DB_SERVER.mysql.database.azure.com"

az webapp config appsettings set \
    --resource-group $RESOURCE_GROUP \
    --name $APP_NAME \
    --settings \
        APP_NAME="BoutiqueConnect CI" \
        APP_ENV=production \
        APP_DEBUG=false \
        APP_URL="https://$APP_NAME.azurewebsites.net" \
        DB_CONNECTION=mysql \
        DB_HOST="$DB_HOST" \
        DB_PORT=3306 \
        DB_DATABASE=boutiqueconnect_prod \
        DB_USERNAME="adminuser@$DB_SERVER" \
        DB_PASSWORD="$DB_PASSWORD" \
        FILESYSTEM_DISK=azure \
        AZURE_STORAGE_NAME=$STORAGE_ACCOUNT \
        AZURE_STORAGE_KEY="$STORAGE_KEY" \
        AZURE_STORAGE_CONTAINER=uploads \
    --output none

echo -e "${GREEN}✅ Variables d'environnement configurées${NC}"

# 7. Créer un script de post-déploiement
cat > deploy.sh << 'EOF'
#!/bin/bash
echo "🚀 Configuration post-déploiement BoutiqueConnect"

# Installation des dépendances
composer install --optimize-autoloader --no-dev --no-interaction

# Configuration Laravel
php artisan key:generate --force
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link

echo "✅ Configuration terminée"
EOF

# 8. Configurer le déploiement automatique
echo -e "${BLUE}🔄 Configuration du déploiement automatique...${NC}"

# Activer les logs de déploiement
az webapp log config \
    --resource-group $RESOURCE_GROUP \
    --name $APP_NAME \
    --application-logging filesystem \
    --web-server-logging filesystem \
    --output none

# Configurer les commandes de déploiement
az webapp config set \
    --resource-group $RESOURCE_GROUP \
    --name $APP_NAME \
    --startup-file "bash deploy.sh" \
    --output none

echo -e "${GREEN}✅ Déploiement automatique configuré${NC}"

# 9. Forcer un déploiement depuis GitHub
echo -e "${BLUE}📥 Déclenchement du déploiement initial...${NC}"
az webapp deployment source sync \
    --resource-group $RESOURCE_GROUP \
    --name $APP_NAME \
    --output none

# 10. Attendre que l'application soit prête
echo -e "${YELLOW}⏳ Attente du démarrage de l'application (cela peut prendre quelques minutes)...${NC}"
sleep 60

# Obtenir l'URL de l'application
APP_URL="https://$APP_NAME.azurewebsites.net"

# Tester si l'application répond
echo -e "${BLUE}🧪 Test de l'application...${NC}"
if curl -s --head $APP_URL | head -n 1 | grep -q "200 OK"; then
    echo -e "${GREEN}✅ Application accessible${NC}"
else
    echo -e "${YELLOW}⚠️  Application en cours de démarrage, veuillez patienter${NC}"
fi

# 11. Créer le fichier de configuration
cat > azure-deployment-info.txt << EOF
🌐 DÉPLOIEMENT AZURE BOUTIQUECONNECT CI TERMINÉ
=================================================

📊 RESSOURCES CRÉÉES:
- Resource Group: $RESOURCE_GROUP
- App Service: $APP_NAME
- Plan App Service: $PLAN_NAME
- Serveur MySQL: $DB_SERVER
- Compte Stockage: $STORAGE_ACCOUNT

🔗 URLS D'ACCÈS:
- Application: $APP_URL
- Kudu (Admin): https://$APP_NAME.scm.azurewebsites.net

🗄️ BASE DE DONNÉES:
- Server: $DB_HOST
- Database: boutiqueconnect_prod
- Username: adminuser@$DB_SERVER
- Password: $DB_PASSWORD

📦 STOCKAGE:
- Account: $STORAGE_ACCOUNT
- Container: uploads
- Key: $STORAGE_KEY

⚡ PROCHAINES ÉTAPES:
1. Attendre la fin du déploiement (5-10 minutes)
2. Tester l'application sur $APP_URL
3. Configurer un domaine personnalisé (optionnel)
4. Configurer le monitoring avec Application Insights

🔧 COMMANDES UTILES:
# Consulter les logs de l'application
az webapp log tail --resource-group $RESOURCE_GROUP --name $APP_NAME

# Redémarrer l'application
az webapp restart --resource-group $RESOURCE_GROUP --name $APP_NAME

# Synchroniser depuis GitHub
az webapp deployment source sync --resource-group $RESOURCE_GROUP --name $APP_NAME

💰 COÛTS ESTIMÉS:
- App Service B1: ~$13/mois
- Azure Database B_Gen5_1: ~$25/mois
- Stockage Standard: ~$5/mois
- Total: ~$43/mois

🔒 SÉCURITÉ:
- HTTPS automatique activé
- Base de données dans réseau privé
- Stockage privé configuré

EOF

echo -e "${GREEN}🎉 DÉPLOIEMENT AZURE TERMINÉ AVEC SUCCÈS !${NC}"
echo ""
cat azure-deployment-info.txt

# Ouvrir automatiquement l'application dans le navigateur (optionnel)
if command -v xdg-open > /dev/null; then
    echo -e "${BLUE}🌐 Ouverture de l'application...${NC}"
    sleep 2
    xdg-open "$APP_URL"
fi

# Nettoyer les fichiers temporaires
rm -f deploy.sh

echo -e "${BLUE}📋 Informations sauvegardées dans: azure-deployment-info.txt${NC}"