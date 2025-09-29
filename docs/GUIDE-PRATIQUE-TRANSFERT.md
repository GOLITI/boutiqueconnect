# 🚚 GUIDE PRATIQUE - EXÉCUTER LE CONTENEUR SUR UN AUTRE PC

## 🎯 **MÉTHODE RECOMMANDÉE : RECONSTRUCTION RAPIDE**

### 📋 **ÉTAPE 1 : PRÉPARER LE TRANSFERT (PC ACTUEL)**

```bash
# 1. Aller dans votre projet
cd /home/marc-goliti/PROJETS/LARAVEL/boutiqueconnect

# 2. Créer l'archive de transfert (sans les gros fichiers)
tar -czf boutiqueconnect-transfer.tar.gz \
  --exclude=vendor \
  --exclude=node_modules \
  --exclude=storage/logs \
  --exclude=.git \
  .

# 3. Vérifier la taille (devrait être ~20-50 MB)
ls -lh boutiqueconnect-transfer.tar.gz
```

### 📁 **ÉTAPE 2 : TRANSFÉRER LES FICHIERS**

**Option A - Clé USB/Disque externe :**
```bash
# Copier sur clé USB
cp boutiqueconnect-transfer.tar.gz /media/[nom-cle-usb]/

# Ou créer un dossier complet
cp -r /home/marc-goliti/PROJETS/LARAVEL/boutiqueconnect /media/[nom-cle-usb]/
```

**Option B - Réseau (si les 2 PCs sont connectés) :**
```bash
# Via SCP (remplacer IP_AUTRE_PC par l'adresse IP)
scp boutiqueconnect-transfer.tar.gz user@IP_AUTRE_PC:/home/user/

# Via rsync (plus rapide)
rsync -avz boutiqueconnect/ user@IP_AUTRE_PC:/home/user/boutiqueconnect/
```

**Option C - Service cloud (Google Drive, Dropbox, etc.) :**
```bash
# Uploader boutiqueconnect-transfer.tar.gz
# Télécharger sur l'autre PC
```

---

## 💻 **ÉTAPE 3 : INSTALLATION SUR LE PC CIBLE**

### 🔧 **3.1 - Installer Docker (si pas déjà fait)**

**Ubuntu/Debian :**
```bash
# Mise à jour système
sudo apt update

# Installation Docker
sudo apt install docker.io docker-compose-plugin

# Démarrer Docker
sudo systemctl start docker
sudo systemctl enable docker

# Ajouter votre utilisateur au groupe docker
sudo usermod -aG docker $USER

# Redémarrer la session (ou redémarrer le PC)
newgrp docker
```

**Autres systèmes :**
```bash
# Script universel Docker
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh

# Docker Compose
sudo curl -L "https://github.com/docker/compose/releases/download/v2.21.0/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
sudo chmod +x /usr/local/bin/docker-compose
```

### 📦 **3.2 - Extraire et préparer le projet**

```bash
# Aller dans le dossier de destination
cd /home/[utilisateur]/

# Extraire l'archive
tar -xzf boutiqueconnect-transfer.tar.gz

# Aller dans le projet
cd boutiqueconnect/

# Vérifier que les fichiers sont là
ls -la
# Vous devez voir: docker-compose.yml, Dockerfile, app/, etc.
```

### ⚙️ **3.3 - Configuration d'environnement**

```bash
# Copier le fichier d'environnement
cp .env.example .env

# Ou utiliser la config Docker
cp .env.docker .env

# Vérifier les permissions (important sur Linux)
sudo chown -R $USER:$USER .
chmod -R 755 .
```

---

## 🚀 **ÉTAPE 4 : DÉMARRAGE DU CONTENEUR**

### 🔄 **4.1 - Premier démarrage (construction + lancement)**

```bash
# Construction et démarrage en une commande
docker-compose up -d --build

# Cette commande va :
# - Télécharger les images Docker (MySQL, Redis, etc.) ~2 GB
# - Construire votre application Laravel
# - Démarrer tous les services
# Temps estimé : 10-20 minutes selon connexion internet
```

### 👀 **4.2 - Suivre la progression**

```bash
# Voir les logs en temps réel
docker-compose logs -f

# Ou voir l'état des services
docker-compose ps
```

### ✅ **4.3 - Vérification que tout fonctionne**

```bash
# Vérifier l'état des conteneurs
docker-compose ps

# Vous devez voir quelque chose comme :
#     Name                   State    Ports
# boutiqueconnect_app       Up       9001/tcp
# boutiqueconnect_db        Up       3307/tcp  
# boutiqueconnect_redis     Up       6379/tcp
# etc.

# Tester la base de données
docker-compose exec app php artisan migrate

# Créer un utilisateur test
docker-compose exec app php artisan tinker --execute="
\$user = new App\Models\User();
\$user->name = 'Test User';
\$user->email = 'test@example.com';
\$user->password = bcrypt('password');
\$user->save();
echo 'Utilisateur créé avec succès !';
"
```

---

## 🌐 **ÉTAPE 5 : ACCÈS AUX SERVICES**

### 🖥️ **Interfaces disponibles :**

```bash
# PhpMyAdmin (gestion base de données)
http://localhost:8090
# Login : boutiqueconnect
# Password : secret

# MailHog (test emails) - si activé
http://localhost:8025

# Application Laravel (via Nginx)
http://localhost:8080
```

### 🗄️ **Base de données :**
```bash
Host: localhost
Port: 3307
Database: boutiqueconnect
Username: boutiqueconnect
Password: secret
```

---

## 🎛️ **GESTION QUOTIDIENNE**

### ⚡ **Commandes utiles :**

```bash
# Démarrer les services
docker-compose up -d

# Arrêter les services
docker-compose down

# Redémarrer un service spécifique
docker-compose restart app

# Voir les logs
docker-compose logs app

# Accéder au shell de l'application
docker-compose exec app bash

# Exécuter des commandes Laravel
docker-compose exec app php artisan migrate
docker-compose exec app php artisan cache:clear
```

### 🧹 **Maintenance :**

```bash
# Libérer l'espace disque
docker system prune -f

# Sauvegarder la base de données
docker-compose exec db mysqldump -u root -psecret boutiqueconnect > backup.sql

# Restaurer une sauvegarde
cat backup.sql | docker-compose exec -T db mysql -u root -psecret boutiqueconnect
```

---

## 🔧 **DÉPANNAGE COURANT**

### ❌ **Problème : "Permission denied"**
```bash
sudo chown -R $USER:$USER /chemin/vers/boutiqueconnect
chmod -R 755 /chemin/vers/boutiqueconnect
```

### ❌ **Problème : "Port already in use"**
```bash
# Voir qui utilise le port
sudo netstat -tlnp | grep :8090

# Arrêter le service qui utilise le port
sudo systemctl stop [service-name]

# Ou modifier les ports dans docker-compose.yml
```

### ❌ **Problème : "Cannot connect to Docker daemon"**
```bash
# Démarrer Docker
sudo systemctl start docker

# Ajouter votre utilisateur au groupe docker
sudo usermod -aG docker $USER
newgrp docker
```

### ❌ **Problème : Conteneurs qui ne démarrent pas**
```bash
# Voir les erreurs détaillées
docker-compose logs app

# Reconstruire complètement
docker-compose down
docker-compose build --no-cache
docker-compose up -d
```

---

## ⚡ **VERSION EXPRESS (pour experts)**

```bash
# Sur PC source : créer archive
tar -czf boutiqueconnect.tar.gz --exclude=vendor --exclude=node_modules .

# Transférer vers PC cible (USB, réseau, etc.)

# Sur PC cible : installation complète
sudo apt install docker.io docker-compose-plugin
tar -xzf boutiqueconnect.tar.gz
cd boutiqueconnect
cp .env.docker .env
docker-compose up -d --build

# Attendre 10-20 minutes
# Accès : http://localhost:8090 (PhpMyAdmin)
```

---

## 📋 **CHECKLIST FINALE**

### ✅ **Avant transfert :**
- [ ] Archive créée (20-50 MB)
- [ ] Fichiers docker-compose.yml et Dockerfile présents
- [ ] Méthode de transfert choisie

### ✅ **Sur PC cible :**
- [ ] Docker installé et démarré
- [ ] Utilisateur dans groupe docker
- [ ] Archive extraite
- [ ] Permissions correctes (755)
- [ ] .env configuré

### ✅ **Après démarrage :**
- [ ] Tous les conteneurs UP (docker-compose ps)
- [ ] Base de données accessible
- [ ] PhpMyAdmin fonctionne (localhost:8090)
- [ ] Migrations exécutées
- [ ] Utilisateur test créé

---

**🎯 Temps total : 30-45 minutes selon la connexion internet**  
**💾 Espace nécessaire : ~5 GB sur PC cible**  
**⚡ Après installation : démarrage en 30 secondes avec `docker-compose up -d`**