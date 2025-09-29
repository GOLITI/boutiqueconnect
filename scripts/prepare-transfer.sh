#!/bin/bash

# 🚀 SCRIPT AUTOMATIQUE - PRÉPARER TRANSFERT BOUTIQUECONNECT
# Usage: ./prepare-transfer.sh

echo "🚚 === PRÉPARATION TRANSFERT BOUTIQUECONNECT ==="
echo ""

# Couleurs
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
NC='\033[0m'

# Répertoire de travail
PROJECT_DIR="/home/marc-goliti/PROJETS/LARAVEL/boutiqueconnect"
TRANSFER_DIR="$HOME/Bureau/boutiqueconnect-transfer"

echo -e "${BLUE}📋 Création de l'archive de transfert...${NC}"

# Créer le dossier de transfert
mkdir -p "$TRANSFER_DIR"

echo -e "${YELLOW}📦 Compression du projet (sans vendor, node_modules, logs)...${NC}"

# Créer l'archive optimisée
cd "$(dirname "$PROJECT_DIR")"
tar -czf "$TRANSFER_DIR/boutiqueconnect-project.tar.gz" \
    --exclude=vendor \
    --exclude=node_modules \
    --exclude=storage/logs \
    --exclude=storage/framework/cache \
    --exclude=storage/framework/sessions \
    --exclude=storage/framework/views \
    --exclude=.git \
    --exclude=public/storage \
    "$(basename "$PROJECT_DIR")"

# Créer les instructions d'installation
cat > "$TRANSFER_DIR/INSTALLER-PC-CIBLE.sh" << 'EOF'
#!/bin/bash

# 🚀 INSTALLATEUR AUTOMATIQUE BOUTIQUECONNECT
# À exécuter sur le PC cible

echo "🚀 === INSTALLATION BOUTIQUECONNECT CI ==="
echo ""

# Vérifier si Docker est installé
if ! command -v docker &> /dev/null; then
    echo "📦 Installation de Docker..."
    
    # Détecter l'OS
    if [[ "$OSTYPE" == "linux-gnu"* ]]; then
        if command -v apt &> /dev/null; then
            # Ubuntu/Debian
            sudo apt update
            sudo apt install -y docker.io docker-compose-plugin
        elif command -v yum &> /dev/null; then
            # CentOS/RHEL
            sudo yum install -y docker docker-compose
        else
            # Autres Linux
            curl -fsSL https://get.docker.com -o get-docker.sh
            sudo sh get-docker.sh
        fi
    else
        echo "❌ OS non supporté automatiquement. Installez Docker manuellement."
        exit 1
    fi
    
    # Démarrer Docker
    sudo systemctl start docker
    sudo systemctl enable docker
    
    # Ajouter utilisateur au groupe docker
    sudo usermod -aG docker $USER
    
    echo "🔄 Redémarrage nécessaire pour finaliser Docker."
    echo "   Après redémarrage, relancez ce script."
    read -p "Appuyez sur Entrée pour continuer ou Ctrl+C pour redémarrer maintenant..."
fi

# Vérifier que Docker fonctionne
if ! docker ps &> /dev/null; then
    echo "❌ Docker n'est pas accessible. Vérifiez votre installation."
    echo "💡 Essayez: sudo systemctl start docker"
    echo "💡 Ou redémarrez votre session: newgrp docker"
    exit 1
fi

echo "✅ Docker est opérationnel !"
echo ""

# Extraire le projet
if [ -f "boutiqueconnect-project.tar.gz" ]; then
    echo "📦 Extraction du projet..."
    tar -xzf boutiqueconnect-project.tar.gz
    cd boutiqueconnect/
else
    echo "❌ Fichier boutiqueconnect-project.tar.gz non trouvé !"
    exit 1
fi

# Configuration
echo "⚙️ Configuration de l'environnement..."
if [ ! -f .env ]; then
    if [ -f .env.docker ]; then
        cp .env.docker .env
    elif [ -f .env.example ]; then
        cp .env.example .env
    fi
fi

# Permissions
sudo chown -R $USER:$USER .
chmod -R 755 .

echo "🚀 Démarrage des conteneurs (cela peut prendre 10-20 minutes)..."
echo "   Docker va télécharger et construire les images nécessaires..."
echo ""

# Démarrer
docker-compose up -d --build

echo ""
echo "⏳ Attente que tous les services démarrent..."
sleep 30

# Vérifier l'état
echo "📊 État des services:"
docker-compose ps

echo ""
echo "🔧 Configuration finale..."

# Migrations
echo "   - Exécution des migrations..."
docker-compose exec -T app php artisan migrate --force 2>/dev/null

# Générer clé
echo "   - Génération de la clé d'application..."
docker-compose exec -T app php artisan key:generate 2>/dev/null

# Lien storage
echo "   - Création du lien de stockage..."
docker-compose exec -T app php artisan storage:link 2>/dev/null

echo ""
echo "🎉 === INSTALLATION TERMINÉE ==="
echo ""
echo "🌐 Accès aux services:"
echo "   📊 PhpMyAdmin: http://localhost:8090"
echo "   📧 MailHog: http://localhost:8025"
echo "   🌐 Nginx: http://localhost:8080"
echo ""
echo "🗄️ Base de données:"
echo "   Host: localhost:3307"
echo "   Database: boutiqueconnect"  
echo "   Username: boutiqueconnect"
echo "   Password: secret"
echo ""
echo "🎯 Commandes utiles:"
echo "   docker-compose ps              # Voir l'état"
echo "   docker-compose logs app        # Voir les logs"
echo "   docker-compose exec app bash   # Accéder au shell"
echo "   docker-compose down            # Arrêter"
echo "   docker-compose up -d           # Redémarrer"
echo ""
EOF

chmod +x "$TRANSFER_DIR/INSTALLER-PC-CIBLE.sh"

# Créer un README simple
cat > "$TRANSFER_DIR/README.md" << 'EOF'
# 🚀 BoutiqueConnect CI - Kit de Transfert

## 📋 Contenu du package
- `boutiqueconnect-project.tar.gz` - Code source complet
- `INSTALLER-PC-CIBLE.sh` - Script d'installation automatique
- `README.md` - Ce fichier

## ⚡ Installation rapide (PC cible)

### 1. Transférer ce dossier sur le PC cible
Via USB, réseau, ou cloud

### 2. Exécuter l'installateur
```bash
cd boutiqueconnect-transfer/
chmod +x INSTALLER-PC-CIBLE.sh
./INSTALLER-PC-CIBLE.sh
```

### 3. Attendre 10-20 minutes
Le script va tout installer automatiquement

### 4. Accéder aux services
- PhpMyAdmin: http://localhost:8090
- Application complète opérationnelle

## 📞 Support
Si problème, consultez GUIDE-PRATIQUE-TRANSFERT.md
EOF

# Copier le guide détaillé
cp "$PROJECT_DIR/GUIDE-PRATIQUE-TRANSFERT.md" "$TRANSFER_DIR/"

echo -e "${GREEN}✅ Archive créée : $(du -h "$TRANSFER_DIR/boutiqueconnect-project.tar.gz" | cut -f1)${NC}"
echo -e "${GREEN}✅ Script d'installation automatique créé${NC}"
echo -e "${GREEN}✅ Documentation copiée${NC}"
echo ""
echo -e "${BLUE}📁 Dossier de transfert : $TRANSFER_DIR${NC}"
echo ""
echo "🎯 PROCHAINES ÉTAPES :"
echo "1. Copiez le dossier '$TRANSFER_DIR' sur le PC cible"
echo "2. Sur le PC cible, exécutez : ./INSTALLER-PC-CIBLE.sh" 
echo "3. Attendez 10-20 minutes"
echo "4. Accédez à http://localhost:8090 (PhpMyAdmin)"
echo ""
echo -e "${YELLOW}💡 L'installateur gère tout : Docker, extraction, configuration, démarrage${NC}"
echo ""