# 🚀 Guide de Démarrage Rapide - Déploiement BoutiqueConnect CI

## 🎯 Options de Déploiement Disponibles

### Option 1 : AWS (Recommandé) - ~$113/mois
- **Avantages** : Coût optimisé, flexibilité, écosystème Laravel
- **Inconvénients** : Configuration plus complexe

### Option 2 : Azure - ~$148/mois  
- **Avantages** : Simplicité App Service, intégration Microsoft
- **Inconvénients** : 24% plus cher

### Option 3 : Serveur Traditionnel (VPS) - ~$20-50/mois
- **Avantages** : Coût très bas, contrôle total
- **Inconvénients** : Maintenance manuelle, pas de scaling automatique

## 📋 Checklist Pré-Déploiement

- [ ] Code pushé sur GitHub ✅
- [ ] Compte AWS ou Azure créé
- [ ] Nom de domaine acheté (optionnel)
- [ ] Variables d'environnement préparées
- [ ] Base de données sauvegardée (si migration)

## ⚡ Déploiement Express (15 minutes)

### 🟢 AWS Express (Recommandé)

```bash
# 1. Clone et préparation
git clone https://github.com/GOLITI/boutiqueconnect.git
cd boutiqueconnect

# 2. Configuration AWS CLI
aws configure
# Entrer: Access Key, Secret Key, Region (us-east-1), Format (json)

# 3. Création rapide de l'infrastructure
./scripts/aws-quick-deploy.sh

# 4. Configuration de l'application
./optimize-production.sh
```

### 🔵 Azure Express

```bash
# 1. Clone et préparation  
git clone https://github.com/GOLITI/boutiqueconnect.git
cd boutiqueconnect

# 2. Configuration Azure CLI
az login
az account set --subscription "Your-Subscription-ID"

# 3. Création rapide de l'infrastructure
./scripts/azure-quick-deploy.sh

# 4. Configuration de l'application
./optimize-production.sh
```

## 🛠️ Script de Déploiement Rapide AWS

Créons le script pour un déploiement AWS en une commande :

```bash
#!/bin/bash
# aws-quick-deploy.sh - Déploiement AWS Express

set -e

echo "🚀 Déploiement Express AWS - BoutiqueConnect CI"

# Variables
REGION="us-east-1"
APP_NAME="boutiqueconnect"
DB_PASSWORD="$(openssl rand -base64 32)"

echo "📋 Configuration:"
echo "- Région: $REGION"
echo "- Application: $APP_NAME"
echo "- DB Password: [GÉNÉRÉ AUTOMATIQUEMENT]"

# 1. Créer la base de données RDS
echo "🗄️ Création de la base de données..."
aws rds create-db-instance \
    --db-instance-identifier $APP_NAME-db \
    --db-instance-class db.t3.micro \
    --engine mysql \
    --master-username admin \
    --master-user-password "$DB_PASSWORD" \
    --allocated-storage 20 \
    --region $REGION

# 2. Créer le bucket S3
echo "📦 Création du stockage S3..."
aws s3api create-bucket \
    --bucket $APP_NAME-storage-$(date +%s) \
    --region $REGION

# 3. Créer l'instance EC2 avec Auto Scaling
echo "💻 Création des instances EC2..."
aws ec2 run-instances \
    --image-id ami-0abcdef1234567890 \
    --count 1 \
    --instance-type t3.medium \
    --key-name your-key-pair \
    --security-groups default \
    --user-data file://user-data.sh \
    --region $REGION

# 4. Attendre que les services soient prêts
echo "⏳ Attente de la création des ressources..."
sleep 300

echo "✅ Infrastructure AWS créée avec succès !"
echo "🔗 Prochaines étapes:"
echo "1. Configurer le DNS (Route 53)"
echo "2. Configurer SSL (ACM)"
echo "3. Tester l'application"
```

## 🎯 Configuration Post-Déploiement

### 1. Configuration du Domaine (Optionnel)

```bash
# AWS Route 53
aws route53 create-hosted-zone \
    --name boutiqueconnect.com \
    --caller-reference $(date +%s)

# Azure DNS
az network dns zone create \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect.com
```

### 2. Configuration SSL Gratuit

```bash
# AWS (Automatique avec ACM)
aws acm request-certificate \
    --domain-name boutiqueconnect.com \
    --validation-method DNS

# Azure (Automatique avec App Service)
az webapp config ssl bind \
    --resource-group boutiqueconnect-rg \
    --name boutiqueconnect-app \
    --certificate-thumbprint auto
```

### 3. Première Connexion

```bash
# Créer le premier utilisateur admin
php artisan tinker
User::create([
    'name' => 'Admin',
    'email' => 'admin@boutiqueconnect.com',
    'password' => Hash::make('SecurePassword123!')
]);
```

## 🏥 Dépannage Rapide

### Erreur 500 (Laravel)
```bash
# Vérifier les logs
tail -f storage/logs/laravel.log

# Régénérer les caches
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

### Erreur de Base de Données
```bash
# Tester la connexion
php artisan migrate:status

# Re-créer les tables
php artisan migrate:fresh --seed
```

### Erreur de Permissions
```bash
# Fixer les permissions
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

## 💰 Optimisation des Coûts

### Mode Économie (Production légère)
```bash
# AWS ~$40/mois
- 1x EC2 t3.small (au lieu de t3.medium)
- RDS db.t3.micro (même config)
- Pas d'Auto Scaling (pour commencer)

# Azure ~$60/mois  
- App Service B1 (au lieu de P1V2)
- Azure Database B_Gen5_1 (même config)
```

### Monitoring des Coûts
```bash
# AWS
aws budgets create-budget --account-id 123456789012 --budget file://budget.json

# Azure
az consumption budget create --budget-name monthly-limit --amount 150
```

## 📊 Tableau de Bord Post-Déploiement

Une fois le déploiement terminé, votre application sera accessible avec :

### URLs d'Accès
- **AWS** : `http://ec2-xxx-xxx-xxx-xxx.compute-1.amazonaws.com`
- **Azure** : `https://boutiqueconnect-app.azurewebsites.net`
- **Domaine personnalisé** : `https://boutiqueconnect.com` (si configuré)

### Monitoring
- **AWS** : CloudWatch Dashboard
- **Azure** : Application Insights
- **Logs** : `/storage/logs/laravel.log`

### Backup Automatique
- **Base de données** : Sauvegarde quotidienne (7 jours)
- **Fichiers** : Réplication S3 ou Blob Storage
- **Code** : Versioning GitHub

## 🎉 Félicitations !

Votre application **BoutiqueConnect CI** est maintenant déployée en production et prête à servir vos utilisateurs !

### Prochaines étapes recommandées :
1. 🔒 Configurer les sauvegardes automatiques
2. 📈 Mettre en place le monitoring des performances  
3. 🚀 Configurer le CI/CD pour les mises à jour
4. 📱 Tester l'application sur différents appareils
5. 👥 Former les utilisateurs finaux

**Support** : Consultez les fichiers de documentation détaillés pour AWS et Azure dans le repository.