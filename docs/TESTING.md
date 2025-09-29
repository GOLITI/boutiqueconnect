# 🧪 Guide des Tests - BoutiqueConnect CI

## 📋 Vue d'ensemble

Ce projet inclut une suite complète de tests pour assurer la qualité et la fiabilité du code avant le déploiement en production.

## 🏗️ Structure des Tests

```
tests/
├── Feature/           # Tests d'intégration et de fonctionnalités
│   ├── AuthenticationTest.php
│   └── SalesTest.php
├── Unit/              # Tests unitaires
│   ├── UserTest.php
│   ├── CustomerTest.php
│   └── ProductTest.php
└── TestCase.php       # Classe de base pour tous les tests
```

## 🚀 Exécution des Tests

### Tests Rapides (Recommandé)
```bash
# Tests de base et vérifications structurelles
./scripts/simple-test.sh
```

### Tests Complets (Nécessite SQLite)
```bash
# Suite complète de tests unitaires et d'intégration
./scripts/test-runner.sh
```

### Tests Spécifiques
```bash
# Tests unitaires seulement
php artisan test --testsuite=Unit

# Tests de fonctionnalités seulement  
php artisan test --testsuite=Feature

# Test d'un fichier spécifique
php artisan test tests/Unit/UserTest.php

# Test d'une méthode spécifique
php artisan test --filter=test_can_create_user
```

## 📊 Couverture des Tests

### Tests Unitaires
- ✅ **UserTest**: Création, validation, relations, sécurité
- ✅ **CustomerTest**: CRUD, crédits, paiements, relations
- ✅ **ProductTest**: Stock, ventes, prix, validation
- ⏳ **SaleTest**: Calculs, gestion stock (à implémenter)
- ⏳ **PaymentTest**: Transactions, validations (à implémenter)

### Tests d'Intégration
- ✅ **AuthenticationTest**: Login, register, sécurité routes
- ✅ **SalesTest**: Processus complet de vente
- ⏳ **CustomersTest**: Gestion clients (à implémenter)
- ⏳ **ProductsTest**: Gestion stock (à implémenter)

### Tests de Sécurité
- ✅ Protection des routes authentifiées
- ✅ Validation des données d'entrée
- ✅ Hashage des mots de passe
- ✅ Protection CSRF (Laravel par défaut)

## 🔧 Configuration des Tests

### Environnement de Test
```bash
# Fichier .env.testing
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
APP_ENV=testing
CACHE_DRIVER=array
SESSION_DRIVER=array
QUEUE_CONNECTION=sync
```

### Base TestCase
```php
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase, WithFaker;
    
    protected function createUser($attributes = [])
    protected function createCustomer($attributes = [])
    protected function createProduct($attributes = [])
    protected function actingAsUser($user = null)
}
```

## 🎯 Tests Critiques

### Avant chaque déploiement
1. **Authentification** - Login/logout fonctionnel
2. **Ventes** - Création vente + réduction stock
3. **Sécurité** - Routes protégées
4. **Modèles** - Relations et validations

### Tests de Performance
```bash
# Vérifier les temps de réponse
php artisan test --coverage
```

## 🚨 Gestion des Erreurs

### Échec de Tests
```bash
# Voir les détails d'un échec
php artisan test --stop-on-failure

# Debug mode verbose
php artisan test --verbose
```

### Common Issues
1. **Base de données**: Vérifier SQLite installé
2. **Extensions PHP**: mbstring, xml, tokenizer requis
3. **Permissions**: `chmod -R 777 storage bootstrap/cache`
4. **Cache**: `php artisan config:clear` avant tests

## 🔄 Intégration CI/CD

### GitHub Actions
Le pipeline CI/CD inclut:
- ✅ Tests automatiques sur push/PR
- ✅ Multiple versions PHP (8.2, 8.3)
- ✅ Analyse de sécurité
- ✅ Vérification qualité code
- ✅ Tests avant déploiement

### Déploiement AWS/Azure
```bash
# Les tests sont automatiquement exécutés avant déploiement
./scripts/aws-quick-deploy.sh    # Inclut tests
./scripts/azure-quick-deploy.sh  # Inclut tests
```

## 📈 Métriques de Qualité

### Objectifs de Couverture
- **Modèles**: 90%+ couverture
- **Contrôleurs**: 80%+ couverture
- **Routes critiques**: 100% testées

### Standards de Qualité
- ✅ Tous les tests passent
- ✅ 0 erreur de syntaxe
- ✅ Validation des données
- ✅ Sécurité des routes

## 🔍 Tests Manuels Recommandés

Avant la mise en production:
1. **Interface Utilisateur**
   - Login/Register fonctionnel
   - Navigation entre pages
   - Formulaires de vente

2. **Fonctionnalités Métier**
   - Création vente complète
   - Gestion stock
   - Notifications

3. **Performance**
   - Temps de chargement < 3s
   - Gestion 100+ produits
   - Multiple utilisateurs simultanés

## 🆘 Support et Dépannage

### Commandes Utiles
```bash
# Reset complet environnement test
php artisan migrate:fresh --env=testing
php artisan config:clear && php artisan cache:clear

# Vérifier configuration
php artisan config:show database
php artisan route:list

# Debug modèles
php artisan tinker
>>> User::count()
>>> Product::all()
```

### Contact Support
- 📧 Logs: `storage/logs/laravel.log`
- 🐛 Issues: GitHub Issues
- 📖 Docs: Laravel Testing Documentation

---

**Prochaines Étapes**: Implémenter les tests manqués (Payment, Credit, Notification) pour une couverture complète à 100% ! 🎯