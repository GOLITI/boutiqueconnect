<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\NotificationService;
use App\Models\Product;
use App\Events\StockLevelLow;
use Illuminate\Support\Facades\Log;

class CheckAlerts extends Command
{
    /**
     * Le nom et la signature de la commande console.
     *
     * @var string
     */
    protected $signature = 'alerts:check';

    /**
     * Description de la commande console.
     *
     * @var string
     */
    protected $description = 'Vérifier et envoyer les alertes automatiques (échéances de crédit, stock bas, etc.)';

    /**
     * Exécuter la commande console.
     */
    public function handle()
    {
        $this->info('Début de la vérification des alertes...');

        try {
            // 1. Vérifier les échéances de crédit
            $this->info('Vérification des échéances de crédit...');
            NotificationService::checkCreditDueDates();
            $this->info('✓ Vérification des échéances terminée');

            // 2. Vérifier les niveaux de stock bas
            $this->info('Vérification des niveaux de stock...');
            $lowStockProducts = Product::whereColumn('stock_quantity', '<=', 'min_stock_alert')
                ->where('min_stock_alert', '>', 0)
                ->get();

            foreach ($lowStockProducts as $product) {
                StockLevelLow::dispatch($product);
            }
            $this->info("✓ Vérification de {$lowStockProducts->count()} produits en rupture de stock");

            // 3. Nettoyage des anciennes notifications
            $this->info('Nettoyage des anciennes notifications...');
            $cleanedCount = NotificationService::cleanupOldNotifications();
            $this->info("✓ {$cleanedCount} anciennes notifications supprimées");

            $this->info('Vérification des alertes terminée avec succès !');
            
            Log::info('Commande alerts:check exécutée avec succès', [
                'low_stock_products' => $lowStockProducts->count(),
                'cleaned_notifications' => $cleanedCount
            ]);

        } catch (\Exception $e) {
            $this->error('Erreur lors de la vérification des alertes: ' . $e->getMessage());
            Log::error('Erreur dans alerts:check', ['error' => $e->getMessage()]);
            return 1;
        }

        return 0;
    }
}