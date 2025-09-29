<?php

namespace App\Listeners;

use App\Events\SaleCreated;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class SendSaleNotification
{
    /**
     * Gérer l'événement de création de vente.
     */
    public function handle(SaleCreated $event): void
    {
        try {
            $sale = $event->sale;
            
            // Créer une notification pour la nouvelle vente
            $customerName = $sale->customer ? $sale->customer->name : 'Anonyme';
            
            Notification::create([
                'user_id' => $sale->user_id,
                'type' => 'sale_created',
                'message' => "Nouvelle vente enregistrée pour " . number_format($sale->total_amount, 0, ',', '.') . " FCFA (Client: {$customerName})",
                'data' => [
                    'sale_id' => $sale->id,
                    'amount' => $sale->total_amount,
                    'customer_name' => $customerName
                ],
                'is_read' => false
            ]);

            Log::info('Notification de vente créée', ['sale_id' => $sale->id]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création de la notification de vente', [
                'sale_id' => $event->sale->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}