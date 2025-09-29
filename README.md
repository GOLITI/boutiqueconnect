# 🛍️ BoutiqueConnect CI - Commerce Ivoirien

## 🎯 Vue d'ensemble

**BoutiqueConnect CI** est une application web moderne de gestion de commerce développée avec **Laravel 12.16.0** et **PHP 8.2**. Cette solution complète permet aux commerçants ivoiriens de gérer efficacement leurs ventes, clients, produits et finances.

### ✨ Fonctionnalités principales

- 🔐 **Authentification sécurisée** avec Laravel Breeze
- 👥 **Gestion des clients** (ajout, modification, suppression)
- 📦 **Catalogue produits** avec prix en FCFA
- 💰 **Système de ventes** complet
- 🎯 **Gestion des crédits** clients
- 💳 **Suivi des paiements**
- 📊 **Tableau de bord** analytique
- 📱 **Interface responsive** (mobile-friendly)
- 🌍 **Localisation** en français

### 🛠️ Technologies utilisées

- **Backend**: Laravel 12.16.0, PHP 8.2
- **Base de données**: MySQL 8.0
- **Frontend**: Blade Templates, Tailwind CSS
- **Authentification**: Laravel Breeze
- **Cache**: Redis
- **Serveur web**: Nginx
- **Containerisation**: Docker & Docker Compose

## 🚀 Installation rapide

### 🐳 Installation Docker (Recommandée)

```bash
# Cloner le projet
git clone https://github.com/GOLITI/boutiqueconnect.git
cd boutiqueconnect

# Démarrer avec Docker
docker-compose up -d --build

# Configuration initiale
docker-compose exec app php artisan migrate
docker-compose exec app php artisan key:generate
```

**Accès**:
- PhpMyAdmin: http://localhost:8090
- Base MySQL: localhost:3307

### 📦 Installation locale

```bash
# Cloner le projet
git clone https://github.com/GOLITI/boutiqueconnect.git
cd boutiqueconnect

# Installer les dépendances
composer install

# Configuration
cp .env.example .env
php artisan key:generate

# Base de données
php artisan migrate

# Démarrage
php artisan serve
```

## 📚 Documentation

La documentation complète se trouve dans le dossier `/docs`:

- **[Guide de démarrage rapide](docs/QUICK_START_GUIDE.md)** - Installation et premiers pas
- **[Déploiement](docs/DEPLOYMENT-OPTIONS.md)** - Options de déploiement (AWS, Azure, Heroku)
- **[Docker](docs/CONTAINERISATION-SUCCESS.md)** - Guide containerisation complète
- **[Tests](docs/TESTING.md)** - Suite de tests automatisés
- **[Transfert](docs/GUIDE-PRATIQUE-TRANSFERT.md)** - Déploiement sur autre PC

## 🌐 Déploiement

### Options disponibles:

1. **🐳 Docker Local** (Développement)
   ```bash
   docker-compose up -d
   ```

2. **☁️ AWS EC2** (~35€/mois)
   ```bash
   ./scripts/deploy/aws-deploy.sh
   ```

3. **☁️ Azure App Service** (~43€/mois)
   ```bash
   ./scripts/deploy/azure-deploy.sh
   ```

4. **🚀 Heroku** (Gratuit/Payant)
   ```bash
   ./scripts/deploy/heroku-deploy.sh
   ```

## 🧪 Tests

```bash
# Tests avec Docker
docker-compose exec app php artisan test

# Script de validation
./scripts/simple-test.sh
```

## 📊 Structure

```
boutiqueconnect/
├── app/                  # Application Laravel
├── database/            # Migrations et seeders  
├── resources/           # Vues, CSS, JS
├── scripts/            # Scripts de déploiement
├── docs/              # Documentation complète
├── docker-compose.yml # Configuration Docker
└── Dockerfile        # Image application
```

## 🤝 Contribution

1. Fork le projet
2. Créer une branche feature
3. Commit des changements
4. Push et ouvrir une Pull Request

## 📄 Licence

Distribué sous licence MIT.

## 📧 Contact

**GOLITI** - [@GOLITI](https://github.com/GOLITI)

---

**🇨🇮 Fait avec ❤️ pour les commerçants de Côte d'Ivoire**