<?php

namespace App\Listeners;

use App\Events\StockLevelLow;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class SendStockAlertNotification
{
    /**
     * Gérer l'événement de stock bas.
     */
    public function handle(StockLevelLow $event): void
    {
        try {
            $product = $event->product;
            
            // Vérifier si une notification similaire n'existe pas déjà
            $existingNotification = Notification::where('user_id', $product->user_id)
                ->where('type', 'stock_alert')
                ->where('is_read', false)
                ->whereJsonContains('data->product_id', $product->id)
                ->first();

            if (!$existingNotification) {
                // Créer une notification pour le stock bas
                Notification::create([
                    'user_id' => $product->user_id,
                    'type' => 'stock_alert',
                    'message' => "Alerte stock : Le produit '{$product->name}' est en rupture (Stock: {$product->stock_quantity})",
                    'data' => [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'current_stock' => $product->stock_quantity,
                        'min_stock_alert' => $product->min_stock_alert
                    ],
                    'is_read' => false
                ]);

                Log::info('Notification d\'alerte stock créée', ['product_id' => $product->id]);
            } else {
                Log::info('Notification d\'alerte stock déjà existante', ['product_id' => $product->id]);
            }
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création de la notification d\'alerte stock', [
                'product_id' => $event->product->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}