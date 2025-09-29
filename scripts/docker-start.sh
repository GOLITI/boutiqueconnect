#!/bin/bash
# docker-start.sh - Script pour démarrer BoutiqueConnect en mode Docker

set -e

# Couleurs pour l'affichage
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

echo -e "${BLUE}🐳 DÉMARRAGE DOCKER - BoutiqueConnect CI${NC}"
echo "============================================="

# Vérifier si Docker est installé
if ! command -v docker &> /dev/null; then
    echo -e "${RED}❌ Docker n'est pas installé.${NC}"
    echo "Installez Docker depuis : https://docs.docker.com/get-docker/"
    exit 1
fi

# Vérifier si Docker Compose est installé
if ! command -v docker-compose &> /dev/null; then
    echo -e "${RED}❌ Docker Compose n'est pas installé.${NC}"
    echo "Installez Docker Compose depuis : https://docs.docker.com/compose/install/"
    exit 1
fi

echo -e "${GREEN}✅ Docker et Docker Compose disponibles${NC}"

# Copier la configuration Docker
if [ ! -f ".env" ]; then
    echo -e "${YELLOW}📝 Création du fichier .env pour Docker...${NC}"
    cp .env.docker .env
    echo -e "${GREEN}✅ Fichier .env créé${NC}"
else
    echo -e "${YELLOW}⚠️ Fichier .env existant détecté${NC}"
    read -p "Utiliser la configuration Docker? (y/N): " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        cp .env.docker .env
        echo -e "${GREEN}✅ Configuration Docker appliquée${NC}"
    fi
fi

# Arrêter les containers existants
echo -e "${YELLOW}🛑 Arrêt des containers existants...${NC}"
docker-compose down --remove-orphans 2>/dev/null || echo "Aucun container à arrêter"

# Construire les images
echo -e "${BLUE}🏗️ Construction des images Docker...${NC}"
docker-compose build --no-cache

# Démarrer les services
echo -e "${BLUE}🚀 Démarrage des services...${NC}"
docker-compose up -d

# Attendre que les services soient prêts
echo -e "${YELLOW}⏳ Attente du démarrage des services...${NC}"
sleep 10

# Installer les dépendances
echo -e "${BLUE}📦 Installation des dépendances...${NC}"
docker-compose exec app composer install --no-dev --optimize-autoloader

# Générer la clé d'application
echo -e "${BLUE}🔑 Génération de la clé d'application...${NC}"
docker-compose exec app php artisan key:generate

# Exécuter les migrations
echo -e "${BLUE}🗄️ Exécution des migrations...${NC}"
docker-compose exec app php artisan migrate:fresh --seed

# Optimiser l'application
echo -e "${BLUE}⚡ Optimisation de l'application...${NC}"
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan route:cache
docker-compose exec app php artisan view:cache

# Créer le lien de stockage
docker-compose exec app php artisan storage:link

# Vérifier l'état des services
echo -e "${YELLOW}🔍 Vérification des services...${NC}"

# Tester la connectivité
if curl -s --head http://localhost:8000 | head -n 1 | grep -q "200 OK"; then
    echo -e "${GREEN}✅ Application web accessible${NC}"
else
    echo -e "${YELLOW}⚠️ Application en cours de démarrage...${NC}"
fi

# Afficher les informations de connexion
echo ""
echo -e "${GREEN}🎉 DÉPLOIEMENT DOCKER TERMINÉ !${NC}"
echo "======================================"
echo ""
echo -e "${BLUE}🌐 Services disponibles:${NC}"
echo "- Application : http://localhost:8000"
echo "- PhpMyAdmin  : http://localhost:8080"
echo "- MailHog     : http://localhost:8025"
echo "- Redis       : localhost:6379"
echo "- MySQL       : localhost:3306"
echo ""
echo -e "${BLUE}🗄️ Base de données:${NC}"
echo "- Host     : localhost (ou db depuis l'app)"
echo "- Port     : 3306"
echo "- Database : boutiqueconnect"
echo "- Username : root"
echo "- Password : secret"
echo ""
echo -e "${BLUE}🔧 Commandes utiles:${NC}"
echo "# Voir les logs"
echo "docker-compose logs -f"
echo ""
echo "# Accéder au shell de l'application"
echo "docker-compose exec app bash"
echo ""
echo "# Arrêter tous les services"
echo "docker-compose down"
echo ""
echo "# Redémarrer un service"
echo "docker-compose restart app"
echo ""
echo "# Exécuter des commandes Artisan"
echo "docker-compose exec app php artisan tinker"
echo "docker-compose exec app php artisan migrate"
echo ""
echo -e "${BLUE}📊 État des containers:${NC}"
docker-compose ps

echo ""
echo -e "${GREEN}🚀 Application prête ! Ouvrez http://localhost:8000${NC}"

# Ouvrir automatiquement le navigateur (optionnel)
if command -v xdg-open > /dev/null; then
    echo -e "${BLUE}🌐 Ouverture automatique du navigateur...${NC}"
    sleep 2
    xdg-open "http://localhost:8000" &
fi