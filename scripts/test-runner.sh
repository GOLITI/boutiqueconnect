#!/bin/bash
# test-runner.sh - Script pour exécuter tous les tests BoutiqueConnect CI

set -e

# Couleurs pour l'affichage
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

echo -e "${BLUE}🧪 SUITE DE TESTS - BoutiqueConnect CI${NC}"
echo "=========================================="

# Vérifier si PHPUnit est disponible
if ! command -v vendor/bin/phpunit &> /dev/null; then
    echo -e "${RED}❌ PHPUnit non trouvé. Installation des dépendances...${NC}"
    composer install --dev --no-interaction
fi

# Nettoyer le cache avant les tests
echo -e "${YELLOW}🧹 Nettoyage du cache...${NC}"
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# Configuration pour les tests
echo -e "${YELLOW}⚙️ Configuration de l'environnement de test...${NC}"
cp .env.example .env.testing 2>/dev/null || echo "Fichier .env.testing existant utilisé"

# Générer la clé d'application pour les tests
php artisan key:generate --env=testing

# Créer la base de données SQLite pour les tests
echo -e "${YELLOW}🗄️ Préparation de la base de données de test...${NC}"
mkdir -p database
touch database/testing.sqlite

# S'assurer que la configuration utilise la bonne base
export DB_CONNECTION=sqlite
export DB_DATABASE=database/testing.sqlite

# Exécuter les migrations pour les tests
php artisan migrate:fresh --env=testing

echo -e "${BLUE}📋 EXÉCUTION DES TESTS${NC}"
echo "========================"

# Tests unitaires
echo -e "${YELLOW}🔧 Tests Unitaires...${NC}"
php artisan test --testsuite=Unit --stop-on-failure

echo -e "${GREEN}✅ Tests unitaires terminés${NC}"
echo ""

# Tests de fonctionnalités
echo -e "${YELLOW}🌐 Tests de Fonctionnalités...${NC}"
php artisan test --testsuite=Feature --stop-on-failure

echo -e "${GREEN}✅ Tests de fonctionnalités terminés${NC}"
echo ""

# Tests complets avec couverture
echo -e "${YELLOW}📊 Rapport de couverture de code...${NC}"
php artisan test --coverage --min=70

# Analyse de code avec PHP CS Fixer (si disponible)
if command -v vendor/bin/php-cs-fixer &> /dev/null; then
    echo -e "${YELLOW}🎨 Vérification du style de code...${NC}"
    vendor/bin/php-cs-fixer fix --dry-run --diff
    echo -e "${GREEN}✅ Style de code vérifié${NC}"
fi

# Tests de sécurité avec Enlightn (si disponible)
if command -v vendor/bin/enlightn &> /dev/null; then
    echo -e "${YELLOW}🔒 Analyse de sécurité...${NC}"
    vendor/bin/enlightn
    echo -e "${GREEN}✅ Analyse de sécurité terminée${NC}"
fi

# Générer le rapport final
echo ""
echo -e "${GREEN}🎉 TOUS LES TESTS SONT PASSÉS AVEC SUCCÈS !${NC}"
echo "============================================="
echo -e "${BLUE}📊 Statistiques:${NC}"

# Compter les tests
UNIT_TESTS=$(find tests/Unit -name "*.php" | wc -l)
FEATURE_TESTS=$(find tests/Feature -name "*.php" | wc -l)
TOTAL_TESTS=$((UNIT_TESTS + FEATURE_TESTS))

echo "- Tests unitaires: $UNIT_TESTS fichiers"
echo "- Tests de fonctionnalités: $FEATURE_TESTS fichiers"
echo "- Total: $TOTAL_TESTS suites de tests"

echo ""
echo -e "${BLUE}🚀 Prêt pour le déploiement en production !${NC}"

# Nettoyer après les tests
rm -f database/testing.sqlite
php artisan config:clear