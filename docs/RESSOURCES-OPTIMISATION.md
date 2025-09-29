# 🔧 RESSOURCES DOCKER - BoutiqueConnect CI

## 📊 ANALYSE DES RESSOURCES ACTUELLES

### 💾 Utilisation Mémoire par Conteneur
```bash
CONTENEUR                    CPU    MÉMOIRE     POURCENTAGE
boutiqueconnect_app         0.06%   68.16 MB      0.58%
boutiqueconnect_db          0.71%  370.70 MB      3.18%  ⚠️ PLUS LOURD
boutiqueconnect_webserver   0.00%    7.39 MB      0.06%
boutiqueconnect_phpmyadmin  0.01%   12.15 MB      0.10%
boutiqueconnect_redis       1.15%    3.23 MB      0.03%
boutiqueconnect_mailhog     0.00%    1.97 MB      0.02%
─────────────────────────────────────────────────────────
TOTAL                       1.93%  463.60 MB      4.07%
```

### 💿 Taille des Images Docker
```bash
IMAGE                       TAILLE      DESCRIPTION
boutiqueconnect_app         697 MB      Application Laravel + PHP 8.2
mysql:8.0                   780 MB      Base de données MySQL ⚠️ GROS
phpmyadmin/phpmyadmin       571 MB      Interface web DB ⚠️ GROS
mailhog/mailhog             392 MB      Simulateur email
nginx:alpine                52.5 MB     Serveur web ✅ LÉGER
redis:7-alpine              41.4 MB     Cache Redis ✅ LÉGER
─────────────────────────────────────────────────────────
TOTAL ESPACE DISQUE        ~2.8 GB     Stockage total utilisé
```

## 🎯 OPTIMISATIONS RECOMMANDÉES

### 🔴 PROBLÈMES IDENTIFIÉS
1. **MySQL (780MB + 370MB RAM)** - Le plus gourmand
2. **PhpMyAdmin (571MB + 12MB RAM)** - Optionnel en production
3. **Application Laravel (697MB)** - Peut être optimisée
4. **Port 8000 supprimé** - Maintenant port 9001

### ✅ SOLUTIONS D'OPTIMISATION

#### 1. 🗄️ MySQL Lite (Économie: ~400MB)
```bash
# Remplacer MySQL 8.0 par MariaDB Alpine
mariadb:10.11-alpine        # 350MB au lieu de 780MB
```

#### 2. 🚫 Désactiver PhpMyAdmin (Économie: ~580MB)
```bash
# Utiliser uniquement en développement
# En production: utiliser mysql-client
```

#### 3. 📱 Application Multi-Stage (Économie: ~200MB)
```dockerfile
# Build optimisé avec suppression des outils de dev
FROM php:8.2-fpm-alpine    # Alpine au lieu d'Ubuntu
```

## 🚚 TRANSFERT VERS UN AUTRE PC

### 📦 MÉTHODE 1: Exportation Complète
```bash
# 1. Créer une archive Docker complète
docker save -o boutiqueconnect-images.tar \
  boutiqueconnect_app:latest \
  mysql:8.0 \
  nginx:alpine \
  redis:7-alpine \
  phpmyadmin/phpmyadmin:latest \
  mailhog/mailhog:latest

# 2. Compresser les données et config
tar -czf boutiqueconnect-project.tar.gz \
  docker-compose.yml \
  Dockerfile \
  nginx.conf \
  .env.docker \
  scripts/ \
  --exclude=vendor \
  --exclude=node_modules \
  --exclude=storage/logs

# 3. Transférer les fichiers (USB, réseau, etc.)
# boutiqueconnect-images.tar (~2.8GB)
# boutiqueconnect-project.tar.gz (~50MB)
```

### 🔄 MÉTHODE 2: Reconstruction Rapide  
```bash
# 1. Transférer uniquement les sources
rsync -avz --exclude={vendor,node_modules,storage/logs} \
  /chemin/vers/boutiqueconnect/ \
  utilisateur@autre-pc:/destination/

# 2. Sur le PC de destination
cd /destination/boutiqueconnect/
docker-compose up -d --build

# Temps: ~10 minutes (téléchargement images)
```

### 🌐 MÉTHODE 3: Registry Docker (Professionnel)
```bash
# 1. Pousser vers Docker Hub
docker tag boutiqueconnect_app:latest moncompte/boutiqueconnect:v1.0
docker push moncompte/boutiqueconnect:v1.0

# 2. Sur autre PC
docker pull moncompte/boutiqueconnect:v1.0
docker-compose up -d
```

## 📍 LOCALISATION DES CONTENEURS

### 🗂️ Emplacements des Données
```bash
# Images Docker
/var/lib/docker/images/           # ~2.8GB
/var/lib/docker/containers/       # ~2MB
/var/lib/docker/volumes/          # ~357MB (base de données)

# Configuration locale  
./docker-compose.yml              # Orchestration
./Dockerfile                      # Image de build
./nginx.conf                     # Config serveur web
./.env.docker                    # Variables d'environnement
```

### 📋 Commandes de Localisation
```bash
# Voir l'espace utilisé
docker system df

# Localiser un conteneur spécifique
docker inspect boutiqueconnect_app | grep MergedDir

# Voir les volumes de données
docker volume ls
docker volume inspect boutiqueconnect_mysql_data
```

## ⚡ OPTIMISATION IMMÉDIATE

### 🔧 Configuration Légère (Économie: ~1GB)
```yaml
# docker-compose.lite.yml
version: '3.8'
services:
  app:
    # Même config mais port 9001 ✅
  
  db:
    image: mariadb:10.11-alpine  # 350MB au lieu de 780MB
    
  # Supprimer PhpMyAdmin (-580MB)
  # Garder uniquement: app, db, nginx, redis
```

### 🚀 Démarrage Optimisé
```bash
# Version allégée
docker-compose -f docker-compose.lite.yml up -d

# Avec limitation de ressources
docker-compose up -d --scale phpmyadmin=0  # Désactive PhpMyAdmin
```

## 💡 RECOMMANDATIONS PAR USAGE

### 🏠 **Développement Local** (Configuration Actuelle)
- ✅ Tous les services (confort maximum)
- RAM nécessaire: ~500MB
- Espace disque: ~3GB

### 🌐 **Serveur de Développement**
```bash
# Supprimer PhpMyAdmin + MailHog
# Garder: app + db + nginx + redis
# RAM nécessaire: ~450MB
# Espace disque: ~2GB
```

### 🏭 **Production**
```bash
# MariaDB Alpine + App optimisée
# Monitoring externe
# RAM nécessaire: ~300MB
# Espace disque: ~1.5GB
```

## 🎯 ACTIONS RECOMMANDÉES

### ⚡ Optimisation Immédiate
1. **Port modifié** : 8000 → 9001 ✅
2. **Désactiver PhpMyAdmin** si pas nécessaire
3. **Limiter la mémoire MySQL** : `--max-allowed-packet=64M`

### 🚚 Pour Transfert
1. **Méthode recommandée** : Reconstruction (Méthode 2)
2. **Temps de transfert** : ~10 minutes 
3. **Prérequis cible** : Docker + Docker Compose

### 📈 Surveillance
```bash
# Monitorer en temps réel
watch -n 2 'docker stats --no-stream'

# Nettoyer périodiquement
docker system prune -f
```

---

**✅ Port 8000 supprimé - Maintenant port 9001**  
**💾 Ressources: 463MB RAM, 2.8GB disque**  
**🚚 Prêt pour transfert vers autre PC**