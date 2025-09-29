# 🏪 BoutiqueConnect CI

![Laravel](https://img.shields.io/badge/Laravel-12.0-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)
![Status](https://img.shields.io/badge/Status-Production%20Ready-success?style=for-the-badge)

## 📋 Vue d'Ensemble

**BoutiqueConnect CI** est une application web complète de gestion commerciale développée avec Laravel, spécialement conçue pour les petits et moyens commerces de Côte d'Ivoire. La solution offre une digitalisation complète des processus de vente, gestion des stocks, suivi des clients et génération de rapports.
Système de gestion complet pour boutiques en Côte d'Ivoire avec notifications en temps réel et interface responsive.

## ✨ Nouvelles Fonctionnalités Ajoutées

### 🔐 Authentification Améliorée
- ✅ **Bouton de visualisation du mot de passe** dans le formulaire d'inscription
- ✅ Interface sécurisée avec validation renforcée

### 📱 Design Responsive Complet
- ✅ **Interface adaptative** pour mobile, tablette et desktop
- ✅ **Tableaux responsives** avec transformation en cartes sur mobile
- ✅ **Navigation mobile** avec sidebar overlay
- ✅ **Formulaires optimisés** pour tous les écrans

### 🔔 Système de Notifications Avancé
- ✅ **Notifications automatiques** pour ventes, crédits, paiements
- ✅ **Alertes de stock bas** en temps réel
- ✅ **Échéances de crédit** avec notifications programmées
- ✅ **Interface en temps réel** avec polling automatique
- ✅ **API REST** pour les notifications

## 🚀 Installation et Configuration

### Prérequis
- PHP 8.1+
- Laravel 10+
- MySQL/PostgreSQL
- Composer
- Node.js & NPM

### Installation
```bash
# Cloner le projet
git clone [url-du-repo]
cd boutiqueconnect

# Installer les dépendances
composer install
npm install

# Configuration
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed

# Assets
npm run build
```

### Configuration des Notifications Automatiques
```bash
# Ajouter au crontab pour les alertes automatiques
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1

# Ou exécuter manuellement
php artisan alerts:check
```

## 📊 Fonctionnalités Principales

### 🎯 Gestion des Ventes
- Création rapide de ventes avec panier
- Gestion des clients (existants/nouveaux)
- Modes de paiement multiples
- Historique complet

### 👥 Gestion des Clients
- Base de données clients
- Suivi des dettes et crédits
- Historique des transactions

### 📦 Gestion des Produits
- Catalogue produits avec images
- Alertes de stock automatiques
- Gestion des prix d'achat/vente
- Seuils d'alerte personnalisables

### 💳 Gestion des Crédits
- Octroi de crédits clients
- Suivi des paiements partiels
- Alertes d'échéances automatiques
- Historique des remboursements

### 📈 Rapports et Analytics
- Rapports de ventes quotidiens/périodiques
- Top des produits vendus
- État des stocks
- Rapport des crédits

## 🔔 Types de Notifications

| Type | Description | Déclencheur |
|------|-------------|-------------|
| `sale_created` | Nouvelle vente enregistrée | Création de vente |
| `credit_created` | Nouveau crédit accordé | Octroi de crédit |
| `payment_received` | Paiement reçu | Remboursement client |
| `stock_alert` | Stock bas détecté | Stock ≤ seuil |
| `credit_due_soon` | Échéance proche | 7 jours avant |
| `credit_overdue` | Paiement en retard | Après échéance |

## 📱 Interface Responsive

### Breakpoints
- **Desktop** : > 1024px
- **Tablette** : 768px - 1024px  
- **Mobile** : < 768px
- **Petit mobile** : < 576px

### Adaptations Mobiles
- Sidebar avec overlay
- Tableaux en cartes
- Formulaires optimisés
- Navigation tactile

## 🛠 Structure Technique

### Architecture des Notifications
```
Events/          # Événements métier
├── SaleCreated.php
├── CreditCreated.php
├── PaymentReceived.php
└── StockLevelLow.php

Listeners/       # Écouteurs d'événements  
├── SendSaleNotification.php
├── SendCreditNotification.php
├── SendPaymentNotification.php
└── SendStockAlertNotification.php

Services/        # Services métier
└── NotificationService.php

Console/Commands/ # Tâches programmées
└── CheckAlerts.php
```

### API Endpoints
```
GET  /notifications/api/unread      # Notifications non lues
GET  /notifications/api/count       # Compteur non lues  
POST /notifications/api/{id}/read   # Marquer comme lu
POST /notifications/api/read-all    # Marquer tout lu
```

## 🎨 Personnalisation

### Variables CSS
```css
:root {
    --blue: #3C91E6;      /* Principal */
    --red: #DB504A;       /* Erreurs */
    --green: #4CAF50;     /* Succès */
    --orange: #FD7238;    /* Avertissement */
}
```

### Configuration
- Seuils d'alerte dans `Product->min_stock_alert`
- Délais d'échéance dans `NotificationService`
- Fréquence de polling dans `notifications.js`

## 📚 Documentation
Voir `DOCUMENTATION.md` pour la documentation complète technique.

## 🤝 Support
Pour toute question ou assistance, consultez la documentation technique ou contactez l'équipe de développement.

---
**BoutiqueConnect CI** - Système de gestion moderne pour boutiques ivoiriennes 🇨🇮

## À propos de Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
