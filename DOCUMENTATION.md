# Documentation - BoutiqueConnect CI

## 📱 Améliorations Apportées

### 🔐 Amélioration du Formulaire d'Inscription

#### Fonctionnalité : Bouton de Visualisation du Mot de Passe
- **Emplacement** : `resources/views/auth/register.blade.php`
- **Description** : Ajout d'un bouton toggle pour afficher/masquer les mots de passe
- **Caractéristiques** :
  - Icône œil (bx-eye) qui se transforme en œil barré (bx-eye-slash)
  - Fonctionne pour les champs "Mot de passe" et "Confirmer le mot de passe"
  - JavaScript intégré pour la fonctionnalité toggle
  - Design responsive et cohérent avec le thème

**Code ajouté :**
```html
<div class="password-input-wrapper">
    <input type="password" id="password" name="password" required>
    <button type="button" class="password-toggle" onclick="togglePassword('password')">
        <i class="bx bx-eye" id="password-eye"></i>
    </button>
</div>
```

### 📱 Amélioration de la Responsivité

#### 1. Améliorations Générales (`public/css/style.css`)

**Breakpoints ajoutés :**
- **1024px** : Tablettes et petits ordinateurs portables
- **768px** : Tablettes
- **576px** : Smartphones
- **375px** : Très petits smartphones

**Améliorations principales :**
- Sidebar adaptative avec overlay sur mobile
- Navigation responsive avec menu hamburger fonctionnel
- Grilles et tableaux adaptés aux petits écrans
- Formulaires optimisés pour mobile (évite le zoom iOS)

#### 2. Tableaux Responsives (`public/css/responsive-tables.css`)

**Fonctionnalités :**
- Transformation des tableaux en cartes sur mobile
- Attributs `data-label` pour afficher les en-têtes
- Scrolling horizontal pour les grands tableaux
- Actions regroupées verticalement sur mobile

**Exemple d'implémentation :**
```html
<td data-label="Nom">{{ $product->name }}</td>
<td data-label="Prix Vente">{{ number_format($product->sale_price, 0, ',', '.') }} XOF</td>
```

#### 3. Sidebar Mobile (`public/js/script.js`)

**Fonctionnalités ajoutées :**
- Overlay sombre pour la sidebar mobile
- Gestion tactile et fermeture par clic extérieur
- Adaptation automatique selon la taille d'écran
- Transitions fluides

---

## 🔔 Système de Notifications Avancé

### 1. Architecture du Système

#### Events (Événements)
- **SaleCreated** : Déclenché lors de la création d'une vente
- **CreditCreated** : Déclenché lors de l'octroi d'un crédit
- **PaymentReceived** : Déclenché lors de la réception d'un paiement
- **StockLevelLow** : Déclenché quand le stock est bas

#### Listeners (Écouteurs)
- **SendSaleNotification** : Envoie une notification pour les nouvelles ventes
- **SendCreditNotification** : Envoie une notification pour les nouveaux crédits
- **SendPaymentNotification** : Envoie une notification pour les paiements reçus
- **SendStockAlertNotification** : Envoie une alerte de stock bas

### 2. Service de Notifications (`app/Services/NotificationService.php`)

**Méthodes principales :**
- `createNotification()` : Création générique de notifications
- `checkCreditDueDates()` : Vérification des échéances de crédit
- `getUnreadCount()` : Compte des notifications non lues
- `markAllAsRead()` : Marquer toutes comme lues
- `cleanupOldNotifications()` : Nettoyage automatique

### 3. Notifications en Temps Réel

#### Interface JavaScript (`public/js/notifications.js`)
- **Polling automatique** : Vérification toutes les 30 secondes
- **API REST** : Routes pour récupérer et modifier les notifications
- **Dropdown interactif** : Affichage des notifications dans la navbar
- **Toasts** : Messages de confirmation visuels

#### Routes API ajoutées :
```php
Route::prefix('api')->group(function () {
    Route::get('/unread', [NotificationApiController::class, 'getUnread']);
    Route::get('/count', [NotificationApiController::class, 'getUnreadCount']);
    Route::post('/{id}/read', [NotificationApiController::class, 'markAsRead']);
    Route::post('/read-all', [NotificationApiController::class, 'markAllAsRead']);
});
```

### 4. Alertes Automatiques

#### Commande Artisan (`app/Console/Commands/CheckAlerts.php`)
```bash
php artisan alerts:check
```

**Fonctionnalités :**
- Vérification des échéances de crédit
- Détection des stocks bas
- Nettoyage des anciennes notifications
- Logging des activités

#### Planification automatique (`app/Console/Kernel.php`)
- **Toutes les heures** : Vérification des alertes
- **Hebdomadaire** : Nettoyage des anciennes notifications

---

## 🔧 Intégration dans les Contrôleurs

### SaleController
```php
// Après création d'une vente
SaleCreated::dispatch($sale);

// Après réduction du stock
if ($product->stock_quantity <= $product->min_stock_alert) {
    StockLevelLow::dispatch($product);
}
```

### CreditController  
```php
// Après création d'un crédit
CreditCreated::dispatch($credit);

// Après réception d'un paiement
PaymentReceived::dispatch($payment);
```

---

## 📊 Types de Notifications

### 1. Notifications de Vente
- **Type** : `sale_created`
- **Message** : "Nouvelle vente enregistrée pour {montant}€ (Client: {nom})"
- **Déclencheur** : Création d'une vente

### 2. Notifications de Crédit
- **Type** : `credit_created`
- **Message** : "Nouveau crédit accordé à {client} : {montant}€"
- **Déclencheur** : Octroi d'un crédit

### 3. Notifications de Paiement
- **Type** : `payment_received`
- **Message** : "Paiement reçu de {client} : {montant}€"
- **Déclencheur** : Réception d'un paiement

### 4. Alertes de Stock
- **Type** : `stock_alert`
- **Message** : "Alerte stock : Le produit '{nom}' est en rupture (Stock: {quantité})"
- **Déclencheur** : Stock inférieur ou égal au seuil

### 5. Alertes d'Échéance
- **Type** : `credit_due_soon`
- **Message** : "Échéance proche : {client} doit {montant}€ dans {jours} jour(s)"
- **Déclencheur** : Échéance dans les 7 jours

### 6. Alertes de Retard
- **Type** : `credit_overdue`
- **Message** : "RETARD : {client} doit {montant}€ depuis {jours} jour(s)"
- **Déclencheur** : Échéance dépassée

---

## 🚀 Utilisation et Configuration

### 1. Activation des Alertes Automatiques

#### Méthode 1 : Cron Job (Recommandée)
```bash
# Ajouter dans crontab
* * * * * cd /path/to/artisan && php artisan schedule:run >> /dev/null 2>&1
```

#### Méthode 2 : Exécution Manuelle
```bash
php artisan alerts:check
```

### 2. Personnalisation des Seuils

Dans les modèles Product :
```php
// Seuil d'alerte de stock
protected $fillable = ['min_stock_alert'];
```

### 3. Configuration des Délais

Dans `NotificationService.php` :
```php
// Échéance proche (7 jours par défaut)
->whereBetween('due_date', [Carbon::now(), Carbon::now()->addDays(7)])

// Nettoyage (30 jours par défaut)
public static function cleanupOldNotifications($daysToKeep = 30)
```

---

## 🎨 Personnalisation de l'Interface

### 1. Styles CSS Personnalisables

#### Variables CSS disponibles :
```css
:root {
    --blue: #3C91E6;      /* Couleur principale */
    --red: #DB504A;       /* Alertes/Erreurs */
    --green: #4CAF50;     /* Succès */
    --orange: #FD7238;    /* Avertissements */
    --grey: #eee;         /* Arrière-plans */
    --dark: #342E37;      /* Textes */
}
```

#### Classes utiles :
```css
.notification-badge      /* Badge de notification */
.notification-dropdown   /* Dropdown des notifications */
.password-toggle        /* Bouton mot de passe */
.responsive-table       /* Tableaux adaptatifs */
```

### 2. Icônes Boxicons

Icônes utilisées :
- `bx-bell` / `bxs-bell` : Notifications
- `bx-eye` / `bx-eye-slash` : Visibilité mot de passe
- `bx-refresh` : Actualiser
- `bx-check-double` : Marquer tout lu

---

## 📝 Maintenance et Support

### 1. Logs et Débogage

Les notifications sont loggées dans :
- `storage/logs/laravel.log`
- Niveau INFO pour les succès
- Niveau ERROR pour les échecs

### 2. Performance

**Optimisations implémentées :**
- Polling intelligent (30 secondes)
- Pagination des notifications
- Nettoyage automatique des anciennes données
- Cache des compteurs non lus

### 3. Sécurité

**Mesures de sécurité :**
- Vérification des propriétaires de notifications
- Tokens CSRF pour toutes les requêtes
- Validation des entrées utilisateur
- Protection contre les injections

---

## 🔄 Évolutions Futures

### Suggestions d'amélioration :
1. **WebSockets** : Notifications en temps réel instantané
2. **Push Notifications** : Notifications navigateur
3. **Email/SMS** : Notifications externes
4. **Tableaux de bord** : Analytics des notifications
5. **API Mobile** : Support applications mobiles

---

*Documentation générée automatiquement - BoutiqueConnect CI v1.0*