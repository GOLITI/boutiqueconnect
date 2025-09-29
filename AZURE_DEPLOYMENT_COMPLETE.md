# 🌐 Guide de Déploiement Azure - BoutiqueConnect CI

## Architecture de Déploiement Azure

```
Azure Front Door / CDN
    ↓
Application Gateway (WAF)
    ↓
App Service (Premium P1V2)
    ↓
Azure Database for MySQL
    ↓
Blob Storage (Hot Tier)
```

## 1. Préparation des Services Azure

### 1.1 Création du Resource Group

```bash
# Créer un resource group
az group create \
    --name boutiqueconnect-rg \
    --location "East US"
```

### 1.2 Configuration Azure Database for MySQL

```bash
# Créer le serveur MySQL
az mysql server create \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-mysql \
    --location "East US" \
    --admin-user adminuser \
    --admin-password 'SecurePassword123!' \
    --sku-name B_Gen5_1 \
    --storage-size 20480 \
    --version 8.0

# Créer la base de données
az mysql db create \
    --resource-group boutiqueconnect-rg \
    --server-name boutiqueconnect-mysql \
    --name boutiqueconnect_prod

# Configurer les règles de firewall
az mysql server firewall-rule create \
    --resource-group boutiqueconnect-rg \
    --server boutiqueconnect-mysql \
    --name AllowAzureServices \
    --start-ip-address 0.0.0.0 \
    --end-ip-address 0.0.0.0
```

### 1.3 Configuration du Stockage Blob

```bash
# Créer un compte de stockage
az storage account create \
    --name boutiqueconnectstorage \
    --resource-group boutiqueconnect-rg \
    --location "East US" \
    --sku Standard_LRS \
    --kind StorageV2

# Créer le container pour les uploads
az storage container create \
    --name uploads \
    --account-name boutiqueconnectstorage \
    --public-access off

# Obtenir les clés d'accès
az storage account keys list \
    --resource-group boutiqueconnect-rg \
    --account-name boutiqueconnectstorage
```

## 2. Configuration de l'App Service

### 2.1 Création du Plan App Service

```bash
# Créer le plan App Service
az appservice plan create \
    --name boutiqueconnect-plan \
    --resource-group boutiqueconnect-rg \
    --location "East US" \
    --sku P1V2 \
    --is-linux
```

### 2.2 Création de l'App Service

```bash
# Créer l'App Service avec PHP 8.2
az webapp create \
    --resource-group boutiqueconnect-rg \
    --plan boutiqueconnect-plan \
    --name boutiqueconnect-app \
    --runtime "PHP|8.2" \
    --deployment-source-url https://github.com/GOLITI/boutiqueconnect.git \
    --deployment-source-branch main
```

### 2.3 Configuration des Variables d'Environnement

```bash
# Configurer les variables d'application
az webapp config appsettings set \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-app \
    --settings \
    APP_NAME="BoutiqueConnect CI" \
    APP_ENV=production \
    APP_DEBUG=false \
    APP_URL="https://boutiqueconnect-app.azurewebsites.net" \
    DB_CONNECTION=mysql \
    DB_HOST="boutiqueconnect-mysql.mysql.database.azure.com" \
    DB_PORT=3306 \
    DB_DATABASE=boutiqueconnect_prod \
    DB_USERNAME="adminuser@boutiqueconnect-mysql" \
    DB_PASSWORD="SecurePassword123!" \
    FILESYSTEM_DISK=azure \
    AZURE_STORAGE_NAME=boutiqueconnectstorage \
    AZURE_STORAGE_KEY="your-storage-key" \
    AZURE_STORAGE_CONTAINER=uploads
```

## 3. Configuration du Déploiement Automatique

### 3.1 Fichier de Configuration Azure (.azure/config)

```yaml
[defaults]
group = boutiqueconnect-rg
sku = P1V2
appserviceplan = boutiqueconnect-plan
location = eastus
web = boutiqueconnect-app
```

### 3.2 Script de Déploiement (deploy.sh)

```bash
#!/bin/bash

echo "🚀 Déploiement Azure - BoutiqueConnect CI"

# Installation des dépendances
echo "📦 Installation des dépendances..."
composer install --optimize-autoloader --no-dev --no-interaction

# Génération de la clé si nécessaire
if [ ! -f .env ]; then
    echo "🔑 Configuration de l'environnement..."
    cp .env.example .env
fi

# Cache des configurations
echo "⚡ Mise en cache..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Migration de la base de données
echo "🗄️ Migration de la base de données..."
php artisan migrate --force

# Lien de stockage
echo "🔗 Configuration du stockage..."
php artisan storage:link

echo "✅ Déploiement terminé !"
```

### 3.3 Configuration du Build Azure DevOps (azure-pipelines.yml)

```yaml
trigger:
- main

pool:
  vmImage: 'ubuntu-latest'

variables:
  phpVersion: '8.2'

stages:
- stage: Build
  displayName: 'Build Stage'
  jobs:
  - job: Build
    displayName: 'Build Job'
    steps:
    - task: UsePhpVersion@0
      inputs:
        versionSpec: '$(phpVersion)'
      displayName: 'Use PHP $(phpVersion)'

    - script: |
        sudo update-alternatives --set php /usr/bin/php$(phpVersion)
        sudo update-alternatives --set phar /usr/bin/phar$(phpVersion)
        sudo update-alternatives --set phpdbg /usr/bin/phpdbg$(phpVersion)
        sudo update-alternatives --set php-cgi /usr/bin/php-cgi$(phpVersion)
        sudo update-alternatives --set phar.phar /usr/bin/phar.phar$(phpVersion)
        php -version
      displayName: 'Configure PHP'

    - script: |
        curl -sS https://getcomposer.org/installer | php
        sudo mv composer.phar /usr/local/bin/composer
        composer install --optimize-autoloader --no-dev --no-interaction
      displayName: 'Install Composer Dependencies'

    - script: |
        cp .env.example .env
        php artisan key:generate
      displayName: 'Configure Laravel'

    - task: ArchiveFiles@2
      inputs:
        rootFolderOrFile: '$(Build.SourcesDirectory)'
        includeRootFolder: false
        archiveType: 'zip'
        archiveFile: '$(Build.ArtifactStagingDirectory)/boutiqueconnect-$(Build.BuildId).zip'
        replaceExistingArchive: true

    - task: PublishBuildArtifacts@1
      inputs:
        PathtoPublish: '$(Build.ArtifactStagingDirectory)'
        ArtifactName: 'drop'

- stage: Deploy
  displayName: 'Deploy Stage'
  dependsOn: Build
  jobs:
  - deployment: Deploy
    displayName: 'Deploy Job'
    environment: 'production'
    strategy:
      runOnce:
        deploy:
          steps:
          - task: AzureWebApp@1
            inputs:
              azureSubscription: 'Azure-Subscription'
              appType: 'webAppLinux'
              appName: 'boutiqueconnect-app'
              package: '$(Pipeline.Workspace)/drop/boutiqueconnect-$(Build.BuildId).zip'
              deploymentMethod: 'zipDeploy'
              
          - task: AzureCLI@2
            inputs:
              azureSubscription: 'Azure-Subscription'
              scriptType: 'bash'
              scriptLocation: 'inlineScript'
              inlineScript: |
                az webapp config appsettings set \
                  --resource-group boutiqueconnect-rg \
                  --name boutiqueconnect-app \
                  --settings APP_KEY="$(APP_KEY)"
```

## 4. Configuration SSL et Domaine Personnalisé

### 4.1 Configuration du Domaine

```bash
# Ajouter un domaine personnalisé
az webapp config hostname add \
    --resource-group boutiqueconnect-rg \
    --webapp-name boutiqueconnect-app \
    --hostname boutiqueconnect.com

# Activer HTTPS
az webapp config ssl bind \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-app \
    --certificate-thumbprint "certificate-thumbprint" \
    --ssl-type SNI
```

### 4.2 Configuration Application Gateway

```bash
# Créer un réseau virtuel
az network vnet create \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-vnet \
    --address-prefix 10.0.0.0/16 \
    --subnet-name appgw-subnet \
    --subnet-prefix 10.0.1.0/24

# Créer une IP publique
az network public-ip create \
    --resource-group boutiqueconnect-rg \
    --name appgw-pip \
    --allocation-method Static \
    --sku Standard

# Créer l'Application Gateway
az network application-gateway create \
    --name boutiqueconnect-appgw \
    --resource-group boutiqueconnect-rg \
    --capacity 2 \
    --sku WAF_v2 \
    --http-settings-cookie-based-affinity Disabled \
    --frontend-port 80 \
    --http-settings-port 80 \
    --http-settings-protocol Http \
    --public-ip-address appgw-pip \
    --vnet-name boutiqueconnect-vnet \
    --subnet appgw-subnet
```

## 5. Configuration du CDN Azure

```bash
# Créer un profil CDN
az cdn profile create \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-cdn \
    --sku Standard_Microsoft

# Créer un endpoint CDN
az cdn endpoint create \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-endpoint \
    --profile-name boutiqueconnect-cdn \
    --origin boutiqueconnect-app.azurewebsites.net \
    --origin-host-header boutiqueconnect-app.azurewebsites.net
```

## 6. Monitoring et Diagnostics

### 6.1 Application Insights

```bash
# Créer Application Insights
az monitor app-insights component create \
    --app boutiqueconnect-insights \
    --location "East US" \
    --resource-group boutiqueconnect-rg \
    --application-type web

# Connecter à l'App Service
az webapp config appsettings set \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-app \
    --settings APPINSIGHTS_INSTRUMENTATIONKEY="your-instrumentation-key"
```

### 6.2 Configuration des Logs

```bash
# Activer les logs de l'application
az webapp log config \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-app \
    --application-logging filesystem \
    --detailed-error-messages true \
    --failed-request-tracing true \
    --web-server-logging filesystem
```

## 7. Sauvegarde et Récupération

### 7.1 Sauvegarde de la Base de Données

```bash
# Configurer la sauvegarde automatique (déjà activée par défaut)
az mysql server configuration set \
    --resource-group boutiqueconnect-rg \
    --server-name boutiqueconnect-mysql \
    --name backup_retention_days \
    --value 7
```

### 7.2 Sauvegarde de l'Application

```bash
# Créer une sauvegarde de l'App Service
az webapp config backup create \
    --resource-group boutiqueconnect-rg \
    --webapp-name boutiqueconnect-app \
    --backup-name daily-backup \
    --storage-account-url "https://boutiqueconnectstorage.blob.core.windows.net/backups" \
    --container-name backups
```

## 8. Configuration de Sécurité

### 8.1 Configuration WAF (Web Application Firewall)

```bash
# Activer WAF sur Application Gateway
az network application-gateway waf-policy create \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-waf-policy \
    --location "East US"

# Configurer les règles WAF
az network application-gateway waf-policy managed-rule rule-set add \
    --policy-name boutiqueconnect-waf-policy \
    --resource-group boutiqueconnect-rg \
    --rule-set-type OWASP \
    --rule-set-version 3.1
```

### 8.2 Configuration de Key Vault

```bash
# Créer Azure Key Vault
az keyvault create \
    --name boutiqueconnect-kv \
    --resource-group boutiqueconnect-rg \
    --location "East US"

# Stocker les secrets
az keyvault secret set \
    --vault-name boutiqueconnect-kv \
    --name DB-PASSWORD \
    --value "SecurePassword123!"
```

## 9. Variables d'Environnement Azure Production

```env
APP_NAME="BoutiqueConnect CI"
APP_ENV=production
APP_KEY=base64:generated-key-here
APP_DEBUG=false
APP_URL=https://boutiqueconnect.com

DB_CONNECTION=mysql
DB_HOST=boutiqueconnect-mysql.mysql.database.azure.com
DB_PORT=3306
DB_DATABASE=boutiqueconnect_prod
DB_USERNAME=adminuser@boutiqueconnect-mysql
DB_PASSWORD=SecurePassword123!

FILESYSTEM_DISK=azure
AZURE_STORAGE_NAME=boutiqueconnectstorage
AZURE_STORAGE_KEY=your-storage-key-here
AZURE_STORAGE_CONTAINER=uploads

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

REDIS_HOST=boutiqueconnect-cache.redis.cache.windows.net
REDIS_PASSWORD=your-redis-password
REDIS_PORT=6380
REDIS_DATABASE=0

MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=your-sendgrid-api-key

APPINSIGHTS_INSTRUMENTATIONKEY=your-instrumentation-key
```

## 10. Coûts Estimés Azure (par mois)

- **App Service (P1V2)**: ~$73
- **Azure Database for MySQL (B_Gen5_1)**: ~$25
- **Blob Storage (100GB)**: ~$5
- **Application Gateway**: ~$30
- **CDN**: ~$10
- **Application Insights**: ~$5
- **Total mensuel**: ~$148

## 11. Commandes de Maintenance

### 11.1 Surveillance et Logs

```bash
# Consulter les logs en temps réel
az webapp log tail \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-app

# Télécharger les logs
az webapp log download \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-app
```

### 11.2 Mise à Jour et Redéploiement

```bash
# Redéployer depuis GitHub
az webapp deployment source sync \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-app

# Redémarrer l'application
az webapp restart \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-app
```

### 11.3 Scaling

```bash
# Scale up (augmenter les ressources)
az appservice plan update \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-plan \
    --sku P2V2

# Scale out (augmenter les instances)
az appservice plan update \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-plan \
    --number-of-workers 3
```

## 12. CI/CD avec GitHub Actions

**Fichier .github/workflows/azure-deploy.yml:**

```yaml
name: Deploy to Azure

on:
  push:
    branches: [ main ]

jobs:
  deploy:
    runs-on: ubuntu-latest
    
    steps:
    - uses: actions/checkout@v2
    
    - name: Setup PHP
      uses: shivammathur/setup-php@v2
      with:
        php-version: '8.2'
        
    - name: Install dependencies
      run: |
        composer install --optimize-autoloader --no-dev
        
    - name: Deploy to Azure
      uses: azure/webapps-deploy@v2
      with:
        app-name: 'boutiqueconnect-app'
        publish-profile: ${{ secrets.AZURE_WEBAPP_PUBLISH_PROFILE }}
        package: '.'
```

Cette configuration Azure offre une solution complète et managée pour BoutiqueConnect CI avec haute disponibilité et sécurité intégrée.