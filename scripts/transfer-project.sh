#!/bin/bash

# 🚚 SCRIPT DE TRANSFERT - BoutiqueConnect CI
# Usage: ./transfer-project.sh [destination_path] [target_user@host]

echo "🚚 === TRANSFERT BOUTIQUECONNECT CI ==="
echo ""

# Configuration
PROJECT_NAME="boutiqueconnect"
SOURCE_DIR="/home/marc-goliti/PROJETS/LARAVEL/boutiqueconnect"
DESTINATION=${1:-"/tmp/boutiqueconnect-transfer"}
TARGET_HOST=${2:-""}

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

print_step() {
    echo -e "${BLUE}📋 $1${NC}"
}

print_success() {
    echo -e "${GREEN}✅ $1${NC}"
}

print_warning() {
    echo -e "${YELLOW}⚠️  $1${NC}"
}

print_error() {
    echo -e "${RED}❌ $1${NC}"
}

# Vérifications préliminaires
print_step "Vérification de l'environnement..."

if ! command -v docker &> /dev/null; then
    print_error "Docker n'est pas installé sur ce système"
    exit 1
fi

if ! command -v docker-compose &> /dev/null; then
    print_error "Docker Compose n'est pas installé sur ce système"
    exit 1
fi

print_success "Docker et Docker Compose détectés"

# Méthode de transfert
echo ""
echo "🎯 Choisissez la méthode de transfert:"
echo "1) 📦 Export complet des images Docker (~3GB)"
echo "2) 🔄 Reconstruction rapide (recommandé - ~100MB)"
echo "3) 🌐 Push vers Docker Hub (nécessite compte)"
echo ""
read -p "Votre choix [1-3]: " choice

case $choice in
    1)
        echo ""
        print_step "=== MÉTHODE 1: EXPORT COMPLET ==="
        
        # Créer le répertoire de destination
        mkdir -p "$DESTINATION"
        
        # Exporter les images Docker
        print_step "Export des images Docker..."
        docker save -o "$DESTINATION/boutiqueconnect-images.tar" \
            boutiqueconnect_app:latest \
            mysql:8.0 \
            nginx:alpine \
            redis:7-alpine \
            phpmyadmin/phpmyadmin:latest \
            mailhog/mailhog:latest 2>/dev/null
        
        if [ $? -eq 0 ]; then
            print_success "Images Docker exportées ($(du -h "$DESTINATION/boutiqueconnect-images.tar" | cut -f1))"
        else
            print_warning "Certaines images n'ont pas pu être exportées"
        fi
        
        # Compresser le projet
        print_step "Compression du code source..."
        cd "$(dirname "$SOURCE_DIR")"
        tar -czf "$DESTINATION/boutiqueconnect-project.tar.gz" \
            --exclude=vendor \
            --exclude=node_modules \
            --exclude=storage/logs \
            --exclude=.git \
            "$(basename "$SOURCE_DIR")"
        
        print_success "Code source compressé ($(du -h "$DESTINATION/boutiqueconnect-project.tar.gz" | cut -f1))"
        
        # Instructions d'installation
        cat > "$DESTINATION/INSTALLATION.md" << 'EOF'
# 📦 INSTALLATION BOUTIQUECONNECT CI

## 🚀 Installation sur le PC de destination

### 1. Prérequis
```bash
# Installer Docker et Docker Compose sur le PC cible
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
sudo apt install docker-compose-plugin
```

### 2. Import des images
```bash
# Charger les images Docker
docker load -i boutiqueconnect-images.tar
```

### 3. Décompression du projet  
```bash
# Extraire le code source
tar -xzf boutiqueconnect-project.tar.gz
cd boutiqueconnect
```

### 4. Démarrage
```bash
# Démarrer l'environnement
docker-compose up -d

# Vérifier l'état
docker-compose ps
```

### 5. Accès
- PhpMyAdmin: http://localhost:8090
- Application: Port 9001 (container interne)

EOF
        ;;
        
    2)
        echo ""
        print_step "=== MÉTHODE 2: RECONSTRUCTION RAPIDE ==="
        
        # Créer le répertoire de destination
        mkdir -p "$DESTINATION"
        
        # Copier les fichiers essentiels
        print_step "Copie des fichiers de configuration..."
        
        rsync -av \
            --exclude=vendor/ \
            --exclude=node_modules/ \
            --exclude=storage/logs/ \
            --exclude=.git/ \
            --exclude=public/storage \
            "$SOURCE_DIR/" "$DESTINATION/boutiqueconnect/"
        
        print_success "Fichiers copiés vers $DESTINATION/boutiqueconnect/"
        
        # Instructions d'installation
        cat > "$DESTINATION/INSTALLATION-RAPIDE.md" << 'EOF'
# ⚡ INSTALLATION RAPIDE - BoutiqueConnect CI

## 🚀 Installation sur le PC de destination

### 1. Prérequis (PC cible)
```bash
# Installer Docker et Docker Compose
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
sudo apt install docker-compose-plugin

# Ou sur Ubuntu/Debian
sudo apt update
sudo apt install docker.io docker-compose-plugin
```

### 2. Installation du projet
```bash
# Aller dans le dossier du projet
cd boutiqueconnect/

# Copier le fichier d'environnement
cp .env.example .env
cp .env.docker .env

# Construire et démarrer
docker-compose up -d --build

# Attendre que les services démarrent (~5-10 minutes)
docker-compose logs -f
```

### 3. Initialisation
```bash
# Générer la clé d'application
docker-compose exec app php artisan key:generate

# Exécuter les migrations
docker-compose exec app php artisan migrate

# Créer le lien de stockage
docker-compose exec app php artisan storage:link

# Installer les dépendances
docker-compose exec app composer install
```

### 4. Vérification
```bash
# Vérifier l'état des services
docker-compose ps

# Tester la base de données
docker-compose exec app php artisan tinker --execute="
echo 'Users: ' . App\Models\User::count();
echo 'Application: ' . app()->version();
"
```

### 5. Accès aux services
- **PhpMyAdmin**: http://localhost:8090
- **Base de données**: localhost:3307
- **Application**: Container port 9001

### 🔧 Dépannage
```bash
# Voir les logs
docker-compose logs app

# Redémarrer les services
docker-compose restart

# Reconstruire complètement
docker-compose down
docker-compose up -d --build
```

### 💾 Ressources nécessaires
- **RAM**: ~500MB
- **Espace disque**: ~3GB (téléchargements inclus)
- **Temps d'installation**: 10-15 minutes
EOF
        ;;
        
    3)
        echo ""
        print_step "=== MÉTHODE 3: DOCKER HUB ==="
        
        read -p "🔑 Nom d'utilisateur Docker Hub: " dockerhub_user
        
        if [ -z "$dockerhub_user" ]; then
            print_error "Nom d'utilisateur requis"
            exit 1
        fi
        
        print_step "Login vers Docker Hub..."
        docker login
        
        print_step "Tag et push de l'image..."
        docker tag boutiqueconnect_app:latest "$dockerhub_user/boutiqueconnect:latest"
        docker push "$dockerhub_user/boutiqueconnect:latest"
        
        # Créer un docker-compose pour la destination
        cat > "$DESTINATION/docker-compose-hub.yml" << EOF
version: '3.8'
services:
  app:
    image: $dockerhub_user/boutiqueconnect:latest
    container_name: boutiqueconnect_app
    restart: unless-stopped
    ports:
      - "9001:9001"
    depends_on:
      - db
      - redis
    networks:
      - boutiqueconnect

  db:
    image: mysql:8.0
    container_name: boutiqueconnect_db
    restart: unless-stopped
    environment:
      MYSQL_DATABASE: boutiqueconnect
      MYSQL_ROOT_PASSWORD: secret
      MYSQL_PASSWORD: secret
      MYSQL_USER: boutiqueconnect
    ports:
      - "3307:3306"
    networks:
      - boutiqueconnect

  redis:
    image: redis:7-alpine
    container_name: boutiqueconnect_redis
    restart: unless-stopped
    ports:
      - "6379:6379"
    networks:
      - boutiqueconnect

  phpmyadmin:
    image: phpmyadmin/phpmyadmin
    container_name: boutiqueconnect_phpmyadmin
    restart: unless-stopped
    environment:
      PMA_HOST: db
      PMA_PORT: 3306
      PMA_ARBITRARY: 1
    ports:
      - "8090:80"
    depends_on:
      - db
    networks:
      - boutiqueconnect

networks:
  boutiqueconnect:
    driver: bridge
EOF

        cat > "$DESTINATION/INSTALLATION-HUB.md" << EOF
# 🌐 INSTALLATION VIA DOCKER HUB

## Installation sur le PC cible
\`\`\`bash
# Télécharger la configuration
wget https://raw.githubusercontent.com/.../docker-compose-hub.yml

# Ou copier le fichier docker-compose-hub.yml

# Démarrer
docker-compose -f docker-compose-hub.yml up -d

# L'image sera téléchargée automatiquement
\`\`\`

Image disponible: **$dockerhub_user/boutiqueconnect:latest**
EOF
        ;;
        
    *)
        print_error "Choix invalide"
        exit 1
        ;;
esac

# Transfert réseau si spécifié
if [ ! -z "$TARGET_HOST" ]; then
    echo ""
    print_step "Transfert vers $TARGET_HOST..."
    
    scp -r "$DESTINATION"/* "$TARGET_HOST:/tmp/boutiqueconnect-transfer/"
    
    if [ $? -eq 0 ]; then
        print_success "Transfert terminé vers $TARGET_HOST"
    else
        print_error "Erreur lors du transfert réseau"
    fi
fi

echo ""
print_success "=== TRANSFERT TERMINÉ ==="
echo ""
echo "📁 Fichiers disponibles dans: $DESTINATION"
echo "📋 Consultez le fichier INSTALLATION*.md pour les instructions"
echo ""

if [ "$choice" = "2" ]; then
    echo "⚡ Méthode rapide sélectionnée:"
    echo "   - Temps d'installation sur PC cible: ~10-15 minutes"
    echo "   - Taille du transfert: $(du -sh "$DESTINATION" | cut -f1)"
    echo "   - Commande sur PC cible: docker-compose up -d --build"
fi

echo ""
echo "🎯 PROCHAINES ÉTAPES:"
echo "1. Transférer le dossier $DESTINATION vers le PC cible"
echo "2. Suivre les instructions du fichier INSTALLATION*.md"
echo "3. Vérifier que Docker est installé sur le PC cible"
echo ""