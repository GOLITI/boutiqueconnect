#!/bin/bash
# heroku-deploy.sh - Déploiement Heroku pour BoutiqueConnect CI

set -e

# Couleurs pour l'affichage
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

echo -e "${BLUE}🚀 Déploiement Heroku - BoutiqueConnect CI${NC}"
echo "============================================="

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

# Vérifier si Heroku CLI est installé
if ! command -v heroku &> /dev/null; then
    echo -e "${RED}❌ Heroku CLI non installé.${NC}"
    echo -e "${YELLOW}Installation automatique...${NC}"
    curl https://cli-assets.heroku.com/install.sh | sh
fi

echo -e "${GREEN}✅ Heroku CLI disponible${NC}"

# Vérifier la connexion Heroku
if ! heroku auth:whoami &> /dev/null; then
    echo -e "${YELLOW}🔐 Connexion à Heroku requise...${NC}"
    heroku login
fi

# Configuration du déploiement
APP_NAME="boutiqueconnect-ci-$(date +%s)"
echo -e "${YELLOW}📋 Configuration du déploiement:${NC}"
echo "- Nom de l'app: $APP_NAME"

# Demander confirmation
read -p "Continuer avec ce nom d'application? (y/N): " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    read -p "Entrez le nom souhaité: " APP_NAME
fi

# Créer l'application Heroku
echo -e "${BLUE}🏗️ Création de l'application Heroku...${NC}"
heroku create $APP_NAME --region eu

echo -e "${GREEN}✅ Application créée: $APP_NAME${NC}"

# Configurer les buildpacks
echo -e "${BLUE}🔧 Configuration des buildpacks...${NC}"
heroku buildpacks:set heroku/php -a $APP_NAME

# Ajouter le buildpack Node.js pour les assets
heroku buildpacks:add --index 1 heroku/nodejs -a $APP_NAME

echo -e "${GREEN}✅ Buildpacks configurés${NC}"

# Configurer les variables d'environnement
echo -e "${BLUE}⚙️ Configuration des variables d'environnement...${NC}"

heroku config:set \
    APP_NAME="BoutiqueConnect CI" \
    APP_ENV=production \
    APP_DEBUG=false \
    APP_URL="https://$APP_NAME.herokuapp.com" \
    LOG_CHANNEL=errorlog \
    -a $APP_NAME

# Générer une clé d'application
APP_KEY=$(php -r "echo 'base64:' . base64_encode(random_bytes(32));")
heroku config:set APP_KEY="$APP_KEY" -a $APP_NAME

echo -e "${GREEN}✅ Variables d'environnement configurées${NC}"

# Ajouter la base de données PostgreSQL (gratuite)
echo -e "${BLUE}🗄️ Ajout de la base de données PostgreSQL...${NC}"
heroku addons:create heroku-postgresql:essential-0 -a $APP_NAME

echo -e "${GREEN}✅ Base de données PostgreSQL ajoutée${NC}"

# Ajouter Redis (optionnel pour cache/sessions)
echo -e "${BLUE}🔴 Ajout de Redis pour le cache...${NC}"
heroku addons:create heroku-redis:mini -a $APP_NAME || echo -e "${YELLOW}⚠️ Redis non ajouté (optionnel)${NC}"

# Configurer le stockage avec Cloudinary (gratuit)
echo -e "${BLUE}☁️ Configuration du stockage Cloudinary...${NC}"
heroku addons:create cloudinary:starter -a $APP_NAME || echo -e "${YELLOW}⚠️ Cloudinary non ajouté (optionnel)${NC}"

# Configurer Git remote
echo -e "${BLUE}📡 Configuration du remote Git...${NC}"
heroku git:remote -a $APP_NAME

echo -e "${GREEN}✅ Remote Git configuré${NC}"

# Préparer les fichiers pour Heroku
echo -e "${BLUE}📝 Préparation des fichiers pour Heroku...${NC}"

# S'assurer que le Procfile existe
if [ ! -f "Procfile" ]; then
    echo "web: vendor/bin/heroku-php-apache2 public/" > Procfile
    echo -e "${GREEN}✅ Procfile créé${NC}"
fi

# Déployer l'application
echo -e "${BLUE}🚀 Déploiement de l'application...${NC}"
git add .
git commit -m "Deploy to Heroku: $(date)" || echo "Rien à committer"

echo -e "${YELLOW}📤 Push vers Heroku...${NC}"
git push heroku main

echo -e "${GREEN}✅ Application déployée${NC}"

# Exécuter les migrations
echo -e "${BLUE}🗄️ Exécution des migrations...${NC}"
heroku run php artisan migrate --force -a $APP_NAME

# Optimiser l'application pour la production
echo -e "${BLUE}⚡ Optimisation pour la production...${NC}"
heroku run php artisan config:cache -a $APP_NAME
heroku run php artisan route:cache -a $APP_NAME
heroku run php artisan view:cache -a $APP_NAME

# Créer le lien de stockage
heroku run php artisan storage:link -a $APP_NAME || echo -e "${YELLOW}⚠️ Storage link non créé${NC}"

# Obtenir l'URL de l'application
APP_URL="https://$APP_NAME.herokuapp.com"

# Ouvrir l'application dans le navigateur
echo -e "${BLUE}🌐 Ouverture de l'application...${NC}"
heroku open -a $APP_NAME

# Créer le fichier de configuration de déploiement
cat > heroku-deployment-info.txt << EOF
🚀 DÉPLOIEMENT HEROKU BOUTIQUECONNECT CI TERMINÉ
=================================================

📊 INFORMATIONS DE DÉPLOIEMENT:
- Nom de l'application: $APP_NAME
- URL: $APP_URL
- Région: Europe (eu)

🗄️ BASE DE DONNÉES:
- Type: PostgreSQL (Essential-0)
- Gestion: heroku pg:info -a $APP_NAME

☁️ SERVICES AJOUTÉS:
- PostgreSQL (Base de données)
- Redis (Cache - optionnel)
- Cloudinary (Stockage - optionnel)

🔗 COMMANDES UTILES:
# Voir les logs
heroku logs --tail -a $APP_NAME

# Accéder au terminal
heroku run bash -a $APP_NAME

# Voir la configuration
heroku config -a $APP_NAME

# Redémarrer l'app
heroku restart -a $APP_NAME

# Mise à jour du code
git push heroku main

# Exécuter des commandes Artisan
heroku run php artisan migrate -a $APP_NAME
heroku run php artisan tinker -a $APP_NAME

📈 MONITORING:
- Métriques: heroku logs -a $APP_NAME
- Performance: Tableau de bord Heroku
- Erreurs: heroku logs --source app -a $APP_NAME

💰 COÛTS:
- Application: Gratuite (550h/mois)
- PostgreSQL: Gratuite (Essential-0)
- Total: 0€/mois 🎉

🔄 MISES À JOUR:
1. Modifier le code
2. git add . && git commit -m "Update"
3. git push heroku main
4. heroku run php artisan migrate -a $APP_NAME (si nouvelles migrations)

🎯 PROCHAINES ÉTAPES:
1. Configurer un domaine personnalisé
2. Ajouter monitoring avancé
3. Configurer les sauvegardes automatiques
4. Optimiser les performances

EOF

echo ""
echo -e "${GREEN}🎉 DÉPLOIEMENT HEROKU TERMINÉ AVEC SUCCÈS !${NC}"
echo ""
cat heroku-deployment-info.txt

echo -e "${BLUE}📋 Informations sauvegardées dans: heroku-deployment-info.txt${NC}"