# 📋 CAHIER DE CHARGES - BOUTIQUECONNECT CI

## 🎯 **1. PRÉSENTATION GÉNÉRALE DU PROJET**

### **1.1 Contexte et enjeux**
**BoutiqueConnect CI** est une application web de gestion commerciale destinée aux petits et moyens commerces de Côte d'Ivoire. Le projet répond aux besoins de digitalisation du secteur commercial local en proposant une solution moderne, accessible et adaptée aux réalités du marché ivoirien.

### **1.2 Objectifs du projet**
- **Digitaliser** la gestion des boutiques et commerces
- **Optimiser** la gestion des stocks et des ventes  
- **Faciliter** le suivi client et la gestion du crédit
- **Automatiser** la génération de rapports
- **Améliorer** la rentabilité grâce aux outils d'analyse

### **1.3 Périmètre fonctionnel**
L'application couvre l'ensemble du cycle commercial : gestion des produits, ventes, clients, crédits, stocks, rapports et notifications.

---

## 🏗️ **2. ARCHITECTURE TECHNIQUE**

### **2.1 Choix technologiques**

#### **Backend**
- **Framework** : Laravel 12.0
- **Langage** : PHP 8.2+
- **Base de données** : MySQL/PostgreSQL
- **ORM** : Eloquent
- **Authentification** : Laravel Sanctum

#### **Frontend** 
- **Moteur de templates** : Blade
- **Framework CSS** : TailwindCSS
- **JavaScript** : Vanilla JS
- **Build tool** : Vite
- **Responsive** : Mobile-first approach

#### **Outils et services**
- **PDF** : DomPDF (barryvdh/laravel-dompdf)
- **IDE Helper** : barryvdh/laravel-ide-helper
- **Testing** : PHPUnit
- **Code Quality** : Laravel Pint

### **2.2 Architecture MVC**

#### **Models (Modèles de données)**
```
├── User.php          - Utilisateurs/Commerçants
├── Customer.php      - Clients de la boutique
├── Product.php       - Produits en stock
├── Sale.php          - Ventes réalisées
├── SaleItem.php      - Détails des ventes
├── Credit.php        - Gestion des crédits
├── Payment.php       - Paiements reçus
└── Notification.php  - Système de notifications
```

#### **Controllers (Logique métier)**
```
├── Auth/                    - Authentification
├── DashboardController      - Tableau de bord
├── ProductController        - CRUD Produits
├── SaleController          - Gestion des ventes
├── CustomerController      - CRUD Clients
├── CreditController        - Gestion du crédit
├── ReportController        - Rapports & PDF
└── NotificationController  - Notifications
```

#### **Views (Interface utilisateur)**
```
├── layouts/     - Templates de base
├── auth/        - Authentification
├── dashboard/   - Tableau de bord
├── products/    - Interface produits
├── sales/       - Interface ventes
├── customers/   - Interface clients
├── credits/     - Interface crédits
└── reports/     - Interface rapports
```

---

## 🗄️ **3. MODÈLE DE DONNÉES**

### **3.1 Schéma de base de données**

#### **Table `users` (Commerçants)**
```sql
CREATE TABLE users (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone_number VARCHAR(20),
    address TEXT,
    profile_photo VARCHAR(255),
    email_verified_at TIMESTAMP NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

#### **Table `customers` (Clients)**
```sql
CREATE TABLE customers (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    name VARCHAR(255) NOT NULL,
    phone_number VARCHAR(20),
    email VARCHAR(255),
    address TEXT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### **Table `products` (Produits)**
```sql
CREATE TABLE products (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    purchase_price DECIMAL(10,2) NOT NULL,
    sale_price DECIMAL(10,2) NOT NULL,
    stock_quantity INT DEFAULT 0,
    min_stock_alert INT DEFAULT 5,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### **Table `sales` (Ventes)**
```sql
CREATE TABLE sales (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    customer_id BIGINT NULL,
    sale_date TIMESTAMP,
    total_amount DECIMAL(10,2) NOT NULL,
    paid_amount DECIMAL(10,2) NOT NULL,
    change_amount DECIMAL(10,2),
    payment_method VARCHAR(50) NOT NULL,
    status VARCHAR(50) DEFAULT 'completed',
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);
```

#### **Table `sale_items` (Détails de vente)**
```sql
CREATE TABLE sale_items (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    sale_id BIGINT NOT NULL,
    product_id BIGINT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);
```

#### **Table `credits` (Gestion du crédit)**
```sql
CREATE TABLE credits (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    customer_id BIGINT NOT NULL,
    sale_id BIGINT NULL,
    amount DECIMAL(10,2) NOT NULL,
    amount_paid DECIMAL(10,2) DEFAULT 0,
    due_date DATE,
    description TEXT,
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE SET NULL
);
```

### **3.2 Relations entre entités**

#### **Relations One-to-Many**
- `User` → `Product` (Un commerçant a plusieurs produits)
- `User` → `Sale` (Un commerçant a plusieurs ventes)
- `User` → `Customer` (Un commerçant a plusieurs clients)
- `User` → `Credit` (Un commerçant gère plusieurs crédits)
- `Customer` → `Credit` (Un client peut avoir plusieurs crédits)
- `Sale` → `SaleItem` (Une vente contient plusieurs articles)

#### **Relations Many-to-Many**
- `Sale` ↔ `Product` (via `SaleItem`)

---

## 🚀 **4. SPÉCIFICATIONS FONCTIONNELLES**

### **4.1 Module d'authentification**

#### **4.1.1 Inscription**
- **Formulaire** : nom, email, mot de passe, confirmation
- **Validation** : email unique, mot de passe 8+ caractères
- **Redirection** : vers tableau de bord après inscription

#### **4.1.2 Connexion**
- **Formulaire** : email, mot de passe, "Se souvenir"
- **Sécurité** : protection CSRF, limitation des tentatives
- **Redirection** : vers page demandée ou dashboard

#### **4.1.3 Profil utilisateur**
- **Modification** : nom, email, téléphone, adresse
- **Photo de profil** : upload et gestion des images
- **Sécurité** : changement de mot de passe

### **4.2 Module de gestion des produits**

#### **4.2.1 Liste des produits**
- **Affichage** : tableau paginé avec recherche
- **Colonnes** : nom, prix d'achat, prix de vente, stock, actions
- **Filtres** : par stock bas, par prix, par nom
- **Actions** : créer, modifier, supprimer

#### **4.2.2 Ajout/Modification de produit**
- **Champs** : nom, description, prix d'achat, prix de vente, stock, seuil d'alerte
- **Validation** : prix positifs, stock entier, nom requis
- **Calcul** : marge bénéficiaire automatique

### **4.3 Module de gestion des ventes**

#### **4.3.1 Interface de vente**
- **Sélection client** : existant ou création rapide
- **Panier dynamique** : ajout/suppression produits JavaScript
- **Calculs temps réel** : total, remise, changement à rendre
- **Méthodes de paiement** : Cash, Mobile Money, Crédit

#### **4.3.2 Processus de vente**
1. **Sélection produits** avec vérification du stock
2. **Calcul automatique** du total
3. **Saisie du montant payé** 
4. **Gestion du crédit** si paiement partiel
5. **Mise à jour automatique** des stocks
6. **Génération de notifications** automatiques

#### **4.3.3 Gestion des annulations**
- **Conditions** : vente dans les 24h, stock disponible
- **Processus** : restauration stock, annulation crédit associé
- **Notifications** : alerte d'annulation

### **4.4 Module de gestion des clients**

#### **4.4.1 Base de données clients**
- **Informations** : nom, téléphone, email, adresse
- **Historique** : ventes, crédits, paiements
- **Statistiques** : montant total acheté, crédit en cours

#### **4.4.2 Fonctionnalités**
- **Recherche** : par nom, téléphone
- **Fiche client** : détails complets avec historique
- **Export** : liste clients en PDF

### **4.5 Module de gestion du crédit**

#### **4.5.1 Création de crédit**
- **Origine** : vente avec paiement partiel ou crédit direct
- **Informations** : montant, échéance, description
- **Suivi** : statut (en cours, remboursé, en retard)

#### **4.5.2 Gestion des paiements**
- **Enregistrement** : montant, date, méthode
- **Calcul automatique** : solde restant
- **Historique** : tous les paiements effectués
- **Notifications** : rappels d'échéance

### **4.6 Module de rapports**

#### **4.6.1 Types de rapports**
1. **Ventes journalières** : ventes du jour avec détails
2. **Ventes périodiques** : analyse sur période donnée
3. **Top produits** : produits les plus vendus
4. **État des stocks** : niveaux d'inventaire actuels
5. **Rapport de crédits** : suivi des créances

#### **4.6.2 Fonctionnalités d'export**
- **Format PDF** : mise en page professionnelle
- **Filtres** : par date, produit, client
- **Graphiques** : représentations visuelles
- **Impression** : optimisé pour impression A4

---

## 🔔 **5. SYSTÈME DE NOTIFICATIONS**

### **5.1 Architecture événementielle**

#### **5.1.1 Événements définis**
- `SaleCreated` : Nouvelle vente enregistrée
- `CreditCreated` : Nouveau crédit accordé  
- `PaymentReceived` : Paiement reçu
- `StockLevelLow` : Alerte stock bas

#### **5.1.2 Listeners et actions**
- **Création automatique** de notifications
- **Mise à jour** des indicateurs
- **Envoi d'alertes** selon priorité

### **5.2 Interface de notifications**

#### **5.2.1 Affichage temps réel**
- **Dropdown** dans la navbar
- **Badge** avec compteur
- **Polling JavaScript** toutes les 30 secondes

#### **5.2.2 Gestion des notifications**
- **Marquer comme lue** : notification individuelle
- **Marquer toutes comme lues** : action groupée
- **Filtrage** : par type, date, statut

---

## 📱 **6. INTERFACE UTILISATEUR**

### **6.1 Design responsive**

#### **6.1.1 Breakpoints**
- **Mobile** : 320px - 767px
- **Tablette** : 768px - 1023px  
- **Desktop** : 1024px+

#### **6.1.2 Composants adaptatifs**
- **Navigation** : burger menu sur mobile
- **Tableaux** : cartes sur mobile, tableau sur desktop
- **Formulaires** : empilage vertical sur mobile

### **6.2 Expérience utilisateur**

#### **6.2.1 Navigation**
- **Menu principal** : accès rapide aux modules
- **Breadcrumb** : fil d'Ariane
- **Raccourcis clavier** : actions fréquentes

#### **6.2.2 Feedback utilisateur**
- **Messages de succès/erreur** : toasts visuels
- **Loading states** : indicateurs de chargement
- **Confirmations** : actions destructives

---

## 🔒 **7. SÉCURITÉ ET PERFORMANCES**

### **7.1 Sécurité**

#### **7.1.1 Authentification**
- **Hachage** : bcrypt pour les mots de passe
- **Sessions** : gestion sécurisée Laravel
- **CSRF** : protection automatique

#### **7.1.2 Autorisation**
- **Middleware auth** : protection des routes
- **Isolation des données** : chaque utilisateur voit ses données uniquement
- **Validation** : côté serveur systématique

#### **7.1.3 Upload de fichiers**
- **Validation MIME** : types de fichiers autorisés
- **Taille limitée** : 2MB maximum
- **Stockage sécurisé** : hors de la racine web

### **7.2 Performances**

#### **7.2.1 Base de données**
- **Indexes** : sur les clés étrangères et champs recherchés
- **Pagination** : limitagtion des résultats
- **Eager loading** : chargement optimisé des relations

#### **7.2.2 Frontend**
- **Minification** : CSS/JS via Vite
- **Optimisation images** : compression et formats adaptés
- **Cache navigateur** : headers appropriés

---

## 🧪 **8. TESTS ET QUALITÉ**

### **8.1 Stratégie de tests**

#### **8.1.1 Tests unitaires**
- **Models** : relations et méthodes
- **Services** : logique métier
- **Helpers** : fonctions utilitaires

#### **8.1.2 Tests fonctionnels**
- **Controllers** : endpoints et réponses
- **Middleware** : sécurité et redirection
- **Forms** : validation et soumission

#### **8.1.3 Tests d'intégration**
- **Processus complets** : création vente, gestion crédit
- **APIs** : notifications temps réel
- **PDF** : génération et contenu

### **8.2 Outils qualité**
- **Laravel Pint** : formatting code PSR-12
- **PHPStan** : analyse statique
- **IDE Helper** : autocomplétion

---

## 🚀 **9. DÉPLOIEMENT ET MAINTENANCE**

### **9.1 Environnements**

#### **9.1.1 Développement**
- **Local** : Laravel Sail / Valet
- **Base de données** : SQLite/MySQL local
- **Debug** : mode debug activé

#### **9.1.2 Production**
- **Serveur** : Linux (Ubuntu/CentOS)
- **Web server** : Nginx/Apache
- **Base de données** : MySQL/PostgreSQL
- **Cache** : Redis/Memcached

### **9.2 Configuration production**

#### **9.2.1 Optimisations**
```bash
composer install --optimize-autoloader --no-dev
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

#### **9.2.2 Sécurité production**
- **HTTPS** : certificat SSL obligatoire  
- **Environment** : variables d'environnement sécurisées
- **Permissions** : droits fichiers restreints
- **Monitoring** : logs et alertes

### **9.3 Maintenance**

#### **9.3.1 Sauvegardes**
- **Base de données** : dump quotidien
- **Fichiers** : storage et uploads
- **Configuration** : .env et configs

#### **9.3.2 Monitoring**
- **Logs** : Laravel Log channels
- **Performance** : temps de réponse
- **Erreurs** : tracking et alertes

---

## 📊 **10. MÉTRIQUES ET INDICATEURS**

### **10.1 KPIs techniques**
- **Temps de réponse** : < 200ms pages standard
- **Disponibilité** : 99.9% uptime
- **Sécurité** : 0 vulnérabilité critique

### **10.2 KPIs fonctionnels**
- **Adoption** : nombre d'utilisateurs actifs
- **Usage** : ventes enregistrées par jour
- **Satisfaction** : feedback utilisateurs

---

## 🔄 **11. ÉVOLUTIONS FUTURES**

### **11.1 Fonctionnalités à développer**
- **API REST** : intégration mobile
- **Multi-devises** : support FCFA/Euros
- **Inventaire avancé** : codes-barres
- **Comptabilité** : rapports fiscaux

### **11.2 Améliorations techniques**
- **PWA** : application mobile progressive
- **WebSockets** : notifications temps réel
- **AI/ML** : prédictions de ventes
- **Blockchain** : traçabilité produits

---

## 📞 **12. SUPPORT ET DOCUMENTATION**

### **12.1 Documentation utilisateur**
- **Guide d'installation** : étapes détaillées
- **Manuel utilisateur** : fonctionnalités par module
- **FAQ** : questions fréquentes
- **Vidéos** : tutoriels visuels

### **12.2 Documentation technique**
- **Code source** : commentaires complets
- **API** : documentation OpenAPI
- **Base de données** : schéma ERD
- **Déploiement** : procédures step-by-step

---

**📧 Contact technique :** [Votre email]  
**📞 Support :** [Votre téléphone]  
**🌐 Documentation :** [URL documentation]

---

*Ce cahier des charges constitue le référentiel complet pour le développement, le déploiement et la maintenance de l'application BoutiqueConnect CI.*